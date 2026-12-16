<?php

/**
 * Read-only business queries of the Saved Queries page of the sales module.
 * id => [title, description, sql]. B to F come from the analytics query pack,
 * P1 and P2 are the player lists of the business proposal.
 */
return [
  'B1' => [
    'group' => 'Machine popularity',
    'title' => 'Top 20 targets by unique finishers - rolling last 12 months',
    'description' => 'Shows which targets have the most distinct players recorded in `headshot` during the last 12 months, along with completion count and first/last completion timestamps in that period.',
    'sql' => <<<'SQL'
SELECT
    t.id AS target_id,
    t.name AS target_name,
    COUNT(*) AS unique_finishers,
    MIN(h.created_at) AS first_completion,
    MAX(h.created_at) AS last_completion
FROM headshot h
JOIN target t ON t.id = h.target_id
JOIN player p ON p.id = h.player_id AND p.status = 10
WHERE h.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
GROUP BY t.id, t.name
ORDER BY unique_finishers DESC
LIMIT 20;
SQL,
  ],
  'B2' => [
    'group' => 'Machine popularity',
    'title' => 'Top 20 targets by unique finishers - all time',
    'description' => 'Same measurement as B1, but over all retained completion history. Older targets have had more time to accumulate completions, so do not compare this directly with a recent-period ranking.',
    'sql' => <<<'SQL'
SELECT
    t.id AS target_id,
    t.name AS target_name,
    COUNT(*) AS unique_finishers,
    MIN(h.created_at) AS first_completion,
    MAX(h.created_at) AS last_completion
FROM headshot h
JOIN target t ON t.id = h.target_id
JOIN player p ON p.id = h.player_id AND p.status = 10
GROUP BY t.id, t.name
ORDER BY unique_finishers DESC
LIMIT 20;
SQL,
  ],
  'B3' => [
    'group' => 'Machine popularity',
    'title' => 'Monthly target completions - 24 complete calendar months',
    'description' => 'Shows the number of completion records and distinct finishers in each month. The range is the last 24 complete calendar months, without the current partial month.',
    'sql' => <<<'SQL'
SELECT
    DATE_FORMAT(h.created_at, '%Y-%m') AS month,
    COUNT(*) AS first_completions_recorded,
    COUNT(DISTINCT h.player_id) AS unique_finishers
FROM headshot h
JOIN player p ON p.id = h.player_id AND p.status = 10
WHERE h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
  AND h.created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
GROUP BY DATE_FORMAT(h.created_at, '%Y-%m')
ORDER BY month;
SQL,
  ],
  'B4' => [
    'group' => 'Machine popularity',
    'title' => 'Top 20 targets by network activity',
    'description' => 'Shows the targets with the most distinct players recorded in `player_target_traffic`, along with cumulative packet and byte totals. Because the network-tracking feature was only about 20 days old when first measured, interpret this as an early sample. It is not a historical monthly trend. `packets_sent` and `bytes_sent` are player to target.',
    'sql' => <<<'SQL'
SELECT
    t.id AS target_id,
    t.name AS target_name,
    COUNT(DISTINCT ptt.player_id) AS unique_players,
    SUM(ptt.packets_sent) AS total_packets_sent,
    SUM(ptt.packets_received) AS total_packets_received,
    SUM(ptt.bytes_sent) AS total_bytes_sent,
    SUM(ptt.bytes_received) AS total_bytes_received,
    ROUND(
        (SUM(ptt.bytes_sent) + SUM(ptt.bytes_received)) / 1048576,
        2
    ) AS total_mib
FROM player_target_traffic ptt
JOIN target t ON t.id = ptt.target_id
GROUP BY t.id, t.name
ORDER BY unique_players DESC, total_bytes_sent DESC
LIMIT 20;
SQL,
  ],
  'C1' => [
    'group' => 'Registrations and VPN activity',
    'title' => 'Monthly registrations and current account attributes',
    'description' => 'Shows how many surviving accounts were created each month, split by current status. `group_1_now` and `group_2_now` count the players currently in group 1 and 2, the current stored value, not a historical snapshot.',
    'sql' => <<<'SQL'
SELECT
    DATE_FORMAT(p.created, '%Y-%m') AS month,
    COUNT(*) AS registrations_surviving,
    SUM(p.status = 10) AS active,
    SUM(p.status = 1) AS suspended,
    SUM(p.status NOT IN (1, 10)) AS other_status,
    SUM(p.academic = 1) AS group_1_now,
    SUM(p.academic = 2) AS group_2_now,
    SUM(pr.country IS NOT NULL AND pr.country NOT IN ('', 'UNK')) AS with_country
FROM player p
LEFT JOIN profile pr ON pr.player_id = p.id
WHERE p.created >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
  AND p.created <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
GROUP BY DATE_FORMAT(p.created, '%Y-%m')
ORDER BY month;
SQL,
  ],
  'C2' => [
    'group' => 'Registrations and VPN activity',
    'title' => 'Monthly distinct players with VPN-history records',
    'description' => 'Shows how many different players had at least one `player_vpn_history` record in each month, and the total number of history records. The record count is not necessarily the number of complete VPN sessions.',
    'sql' => <<<'SQL'
SELECT
    DATE_FORMAT(v.ts, '%Y-%m') AS month,
    COUNT(*) AS vpn_connect_events,
    COUNT(DISTINCT v.player_id) AS unique_players_with_vpn_records
FROM player_vpn_history v
JOIN player p ON p.id = v.player_id AND p.status = 10
WHERE v.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
  AND v.ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
GROUP BY DATE_FORMAT(v.ts, '%Y-%m')
ORDER BY month;
SQL,
  ],
  'C3' => [
    'group' => 'Registrations and VPN activity',
    'title' => 'Monthly players with different kinds of tracked activity',
    'description' => 'Combines six activity sources and counts distinct players by month and activity type. `players_with_tracked_activity` is the union of players appearing in any of those sources. Each category is a distinct-player count, not an event count.',
    'sql' => <<<'SQL'
SELECT
    month,
    COUNT(DISTINCT activity.player_id) AS players_with_tracked_activity,
    COUNT(DISTINCT CASE WHEN source = 'vpn' THEN activity.player_id END) AS vpn_players,
    COUNT(DISTINCT CASE WHEN source = 'spin' THEN activity.player_id END) AS players_with_spin_requests,
    COUNT(DISTINCT CASE WHEN source = 'instance' THEN activity.player_id END) AS players_with_private_instance_events,
    COUNT(DISTINCT CASE WHEN source = 'headshot' THEN activity.player_id END) AS finishers,
    COUNT(DISTINCT CASE WHEN source = 'finding' THEN activity.player_id END) AS finding_players,
    COUNT(DISTINCT CASE WHEN source = 'treasure' THEN activity.player_id END) AS treasure_players
FROM (
    SELECT DATE_FORMAT(ts, '%Y-%m') AS month, player_id, 'vpn' AS source
    FROM player_vpn_history
    WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND ts < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
      AND player_id IS NOT NULL

    UNION ALL

    SELECT DATE_FORMAT(created_at, '%Y-%m'), player_id, 'spin'
    FROM spin_history
    WHERE created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND created_at < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')

    UNION ALL

    SELECT DATE_FORMAT(ts, '%Y-%m'), player_id, 'instance'
    FROM target_instance_audit
    WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND ts < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')

    UNION ALL

    SELECT DATE_FORMAT(created_at, '%Y-%m'), player_id, 'headshot'
    FROM headshot
    WHERE created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND created_at < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')

    UNION ALL

    SELECT DATE_FORMAT(ts, '%Y-%m'), player_id, 'finding'
    FROM player_finding
    WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND ts < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')

    UNION ALL

    SELECT DATE_FORMAT(ts, '%Y-%m'), player_id, 'treasure'
    FROM player_treasure
    WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01') AND ts < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
) AS activity
JOIN player p ON p.id = activity.player_id AND p.status = 10
WHERE activity.player_id <> 1
GROUP BY month
ORDER BY month;
SQL,
  ],
  'D1' => [
    'group' => 'Spins and target instance audit',
    'title' => 'Most frequently recorded targets in spin history',
    'description' => 'Shows the number of `spin_history` records and distinct players per target during the last 12 complete calendar months. Each record is a processed restart request; player 1 (health check) is excluded.',
    'sql' => <<<'SQL'
SELECT
    t.id AS target_id,
    t.name AS target_name,
    COUNT(*) AS spin_records,
    COUNT(DISTINCT sh.player_id) AS unique_players_with_spin_records,
    MIN(sh.created_at) AS first_seen,
    MAX(sh.created_at) AS last_seen
FROM spin_history sh
JOIN target t ON t.id = sh.target_id
WHERE sh.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01')
  AND sh.created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
  AND sh.player_id <> 1
GROUP BY t.id, t.name
ORDER BY unique_players_with_spin_records DESC, spin_records DESC
LIMIT 30;
SQL,
  ],
  'D2' => [
    'group' => 'Spins and target instance audit',
    'title' => 'Target-instance audit operation codes',
    'description' => 'Shows how many audit records exist for each `op` code, the number of players and targets, the reboot values, and the time range. `i` = instance inserted, `u` = IP set, cleared or changed, `d` = deleted; private instances only.',
    'sql' => <<<'SQL'
SELECT
    op,
    CASE op WHEN 'i' THEN 'instance inserted' WHEN 'u' THEN 'IP set, cleared or changed' WHEN 'd' THEN 'deleted' END AS meaning,
    COUNT(*) AS records,
    COUNT(DISTINCT player_id) AS unique_players,
    COUNT(DISTINCT target_id) AS unique_targets,
    MIN(reboot) AS minimum_reboot,
    MAX(reboot) AS maximum_reboot,
    MIN(ts) AS first_record,
    MAX(ts) AS last_record
FROM target_instance_audit
GROUP BY op
ORDER BY records DESC;
SQL,
  ],
  'D3' => [
    'group' => 'Spins and target instance audit',
    'title' => 'Monthly target-instance audit operation counts',
    'description' => 'Shows how those operation codes vary by month. Use alongside D2.',
    'sql' => <<<'SQL'
SELECT
    DATE_FORMAT(ts, '%Y-%m') AS month,
    op,
    CASE op WHEN 'i' THEN 'instance inserted' WHEN 'u' THEN 'IP set, cleared or changed' WHEN 'd' THEN 'deleted' END AS meaning,
    COUNT(*) AS records,
    COUNT(DISTINCT player_id) AS unique_players
FROM target_instance_audit
WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
  AND ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
GROUP BY month, op
ORDER BY month, op;
SQL,
  ],
  'E1' => [
    'group' => 'Activity stream classifications',
    'title' => 'Most frequent activity stream classifications',
    'description' => 'Groups `stream` records by model, title and public title. It shows event counts, distinct players and first/last timestamps. It deliberately excludes `message` and `pubmessage` fields because those may contain detailed event text that is not needed for this aggregate analysis.',
    'sql' => <<<'SQL'
SELECT
    model,
    title,
    pubtitle,
    COUNT(*) AS event_records,
    COUNT(DISTINCT player_id) AS unique_players,
    MIN(ts) AS first_event,
    MAX(ts) AS last_event
FROM stream
WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
  AND ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
GROUP BY model, title, pubtitle
ORDER BY event_records DESC
LIMIT 100;
SQL,
  ],
  'F1' => [
    'group' => 'Difficulty engagement and VPN retention',
    'title' => 'Target engagement by difficulty and category',
    'description' => "Shows each target's difficulty/category alongside spin-history records, distinct players with spin-history records, distinct finishers, finding players and treasure players in the last 12 complete calendar months. This is intended to compare engagement and progression across difficulty levels. `target.difficulty` indexes beginner, basic, intermediate, advanced, expert, guru, insane (0 to 6); the label column below shows it.",
    'sql' => <<<'SQL'
SELECT
    t.id AS target_id,
    t.name AS target_name,
    t.active AS target_active,
    t.difficulty,
    ELT(t.difficulty + 1, 'beginner', 'basic', 'intermediate', 'advanced', 'expert', 'guru', 'insane') AS difficulty_label,
    t.category,
    COALESCE(s.spin_events, 0) AS spin_events,
    COALESCE(s.players_with_spin_records, 0) AS players_with_spin_records,
    COALESCE(h.finishers, 0) AS finishers,
    COALESCE(f.finding_players, 0) AS finding_players,
    COALESCE(tr.treasure_players, 0) AS treasure_players
FROM target t
LEFT JOIN (
    SELECT
        target_id,
        COUNT(*) AS spin_events,
        COUNT(DISTINCT player_id) AS players_with_spin_records
    FROM spin_history
    WHERE created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01')
      AND created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
      AND player_id <> 1
    GROUP BY target_id
) s ON s.target_id = t.id
LEFT JOIN (
    SELECT
        target_id,
        COUNT(DISTINCT player_id) AS finishers
    FROM headshot
    WHERE created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01')
      AND created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY target_id
) h ON h.target_id = t.id
LEFT JOIN (
    SELECT
        fi.target_id,
        COUNT(DISTINCT pf.player_id) AS finding_players
    FROM player_finding pf
    JOIN finding fi ON fi.id = pf.finding_id
    WHERE pf.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01')
      AND pf.ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY fi.target_id
) f ON f.target_id = t.id
LEFT JOIN (
    SELECT
        tr.target_id,
        COUNT(DISTINCT pt.player_id) AS treasure_players
    FROM player_treasure pt
    JOIN treasure tr ON tr.id = pt.treasure_id
    WHERE pt.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01')
      AND pt.ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY tr.target_id
) tr ON tr.target_id = t.id
ORDER BY t.difficulty DESC, players_with_spin_records DESC;
SQL,
  ],
  'F2' => [
    'group' => 'Difficulty engagement and VPN retention',
    'title' => 'VPN retention by first-VPN month',
    'description' => 'Groups players by the month of their first recorded VPN-history entry, then shows what percentage have another VPN-history record in each subsequent month. Month 0 is the first recorded month. This measures VPN-history retention, not registration retention, and does not include people who registered but never connected.',
    'sql' => <<<'SQL'
WITH first_vpn AS (
    SELECT
        v.player_id,
        MIN(v.ts) AS first_seen
    FROM player_vpn_history v
    JOIN player p ON p.id = v.player_id AND p.status = 10
    GROUP BY v.player_id
),
cohorts AS (
    SELECT
        DATE_FORMAT(first_seen, '%Y-%m') AS cohort_month,
        player_id
    FROM first_vpn
    WHERE first_seen >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND first_seen <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
),
cohort_sizes AS (
    SELECT
        cohort_month,
        COUNT(*) AS cohort_size
    FROM cohorts
    GROUP BY cohort_month
),
activity AS (
    SELECT DISTINCT
        player_id,
        DATE_FORMAT(ts, '%Y-%m') AS activity_month
    FROM player_vpn_history
    WHERE ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
      AND player_id IS NOT NULL
)
SELECT
    c.cohort_month,
    TIMESTAMPDIFF(
        MONTH,
        STR_TO_DATE(CONCAT(c.cohort_month, '-01'), '%Y-%m-%d'),
        STR_TO_DATE(CONCAT(a.activity_month, '-01'), '%Y-%m-%d')
    ) AS months_since_first_vpn,
    cs.cohort_size,
    COUNT(DISTINCT c.player_id) AS returning_players,
    ROUND(
        COUNT(DISTINCT c.player_id) * 100.0 / cs.cohort_size,
        2
    ) AS retention_percentage
FROM cohorts c
JOIN cohort_sizes cs ON cs.cohort_month = c.cohort_month
JOIN activity a ON a.player_id = c.player_id
WHERE a.activity_month >= c.cohort_month
GROUP BY
    c.cohort_month,
    months_since_first_vpn,
    cs.cohort_size
ORDER BY c.cohort_month, months_since_first_vpn;
SQL,
  ],
  'Y1' => [
    'group' => 'Year over year comparison',
    'title' => 'Monthly registrations compared with the same month last year',
    'description' => 'The last 12 complete calendar months. `this_year` is the number of surviving accounts created in the month, `last_year` the same month one year earlier. `growth_percent` is empty when last year had none. Deleted accounts are not in the count.',
    'sql' => <<<'SQL'
WITH RECURSIVE months (month_start, n) AS (
    SELECT DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01'), 1
    UNION ALL
    SELECT month_start + INTERVAL 1 MONTH, n + 1 FROM months WHERE n < 12
),
monthly AS (
    SELECT DATE_FORMAT(created, '%Y-%m-01') AS month_start, COUNT(*) AS total
    FROM player
    WHERE created >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND created <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY DATE_FORMAT(created, '%Y-%m-01')
)
SELECT
    DATE_FORMAT(m.month_start, '%Y-%m') AS month,
    COALESCE(cur.total, 0) AS this_year,
    COALESCE(prev.total, 0) AS last_year,
    COALESCE(cur.total, 0) - COALESCE(prev.total, 0) AS change_count,
    ROUND((COALESCE(cur.total, 0) - COALESCE(prev.total, 0)) * 100 / NULLIF(prev.total, 0), 1) AS growth_percent
FROM months m
LEFT JOIN monthly cur ON cur.month_start = m.month_start
LEFT JOIN monthly prev ON prev.month_start = m.month_start - INTERVAL 1 YEAR
ORDER BY m.month_start;
SQL,
  ],
  'Y2' => [
    'group' => 'Year over year comparison',
    'title' => 'Monthly target completions compared with the same month last year',
    'description' => 'The last 12 complete calendar months. Completions are the headshot records of active players and finishers are the distinct players among them. `last_year` is the same month one year earlier. `growth_percent` is empty when last year had none.',
    'sql' => <<<'SQL'
WITH RECURSIVE months (month_start, n) AS (
    SELECT DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01'), 1
    UNION ALL
    SELECT month_start + INTERVAL 1 MONTH, n + 1 FROM months WHERE n < 12
),
monthly AS (
    SELECT DATE_FORMAT(h.created_at, '%Y-%m-01') AS month_start,
        COUNT(*) AS completions,
        COUNT(DISTINCT h.player_id) AS finishers
    FROM headshot h
    JOIN player p ON p.id = h.player_id AND p.status = 10
    WHERE h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND h.created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY DATE_FORMAT(h.created_at, '%Y-%m-01')
)
SELECT
    DATE_FORMAT(m.month_start, '%Y-%m') AS month,
    COALESCE(cur.completions, 0) AS completions_this_year,
    COALESCE(prev.completions, 0) AS completions_last_year,
    ROUND((COALESCE(cur.completions, 0) - COALESCE(prev.completions, 0)) * 100 / NULLIF(prev.completions, 0), 1) AS completions_growth_percent,
    COALESCE(cur.finishers, 0) AS finishers_this_year,
    COALESCE(prev.finishers, 0) AS finishers_last_year,
    ROUND((COALESCE(cur.finishers, 0) - COALESCE(prev.finishers, 0)) * 100 / NULLIF(prev.finishers, 0), 1) AS finishers_growth_percent
FROM months m
LEFT JOIN monthly cur ON cur.month_start = m.month_start
LEFT JOIN monthly prev ON prev.month_start = m.month_start - INTERVAL 1 YEAR
ORDER BY m.month_start;
SQL,
  ],
  'Y3' => [
    'group' => 'Year over year comparison',
    'title' => 'Monthly VPN players compared with the same month last year',
    'description' => 'The last 12 complete calendar months. Counts the distinct active players with at least one `player_vpn_history` record in the month. `last_year` is the same month one year earlier. `growth_percent` is empty when last year had none.',
    'sql' => <<<'SQL'
WITH RECURSIVE months (month_start, n) AS (
    SELECT DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01'), 1
    UNION ALL
    SELECT month_start + INTERVAL 1 MONTH, n + 1 FROM months WHERE n < 12
),
monthly AS (
    SELECT DATE_FORMAT(v.ts, '%Y-%m-01') AS month_start, COUNT(DISTINCT v.player_id) AS total
    FROM player_vpn_history v
    JOIN player p ON p.id = v.player_id AND p.status = 10
    WHERE v.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND v.ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    GROUP BY DATE_FORMAT(v.ts, '%Y-%m-01')
)
SELECT
    DATE_FORMAT(m.month_start, '%Y-%m') AS month,
    COALESCE(cur.total, 0) AS this_year,
    COALESCE(prev.total, 0) AS last_year,
    COALESCE(cur.total, 0) - COALESCE(prev.total, 0) AS change_count,
    ROUND((COALESCE(cur.total, 0) - COALESCE(prev.total, 0)) * 100 / NULLIF(prev.total, 0), 1) AS growth_percent
FROM months m
LEFT JOIN monthly cur ON cur.month_start = m.month_start
LEFT JOIN monthly prev ON prev.month_start = m.month_start - INTERVAL 1 YEAR
ORDER BY m.month_start;
SQL,
  ],
  'Y4' => [
    'group' => 'Year over year comparison',
    'title' => 'Growth summary: last 12 months compared with the 12 months before',
    'description' => 'One row per measure. `last_12_months` is the last 12 complete calendar months and `previous_12_months` the 12 months before them. Distinct players are counted over the whole period, so they are not the sum of the monthly figures. `growth_percent` is empty when the previous period had none.',
    'sql' => <<<'SQL'
SELECT
    t.measure,
    t.last_12_months,
    t.previous_12_months,
    t.last_12_months - t.previous_12_months AS change_count,
    ROUND((t.last_12_months - t.previous_12_months) * 100 / NULLIF(t.previous_12_months, 0), 1) AS growth_percent
FROM (
    SELECT 'Registrations (surviving accounts)' AS measure,
        COUNT(CASE WHEN created >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN 1 END) AS last_12_months,
        COUNT(CASE WHEN created <  DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN 1 END) AS previous_12_months
    FROM player
    WHERE created >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND created <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    UNION ALL
    SELECT 'Target completions',
        COUNT(CASE WHEN h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN 1 END),
        COUNT(CASE WHEN h.created_at <  DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN 1 END)
    FROM headshot h
    JOIN player p ON p.id = h.player_id AND p.status = 10
    WHERE h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND h.created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    UNION ALL
    SELECT 'Distinct finishers',
        COUNT(DISTINCT CASE WHEN h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN h.player_id END),
        COUNT(DISTINCT CASE WHEN h.created_at <  DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN h.player_id END)
    FROM headshot h
    JOIN player p ON p.id = h.player_id AND p.status = 10
    WHERE h.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND h.created_at <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
    UNION ALL
    SELECT 'Distinct players with VPN records',
        COUNT(DISTINCT CASE WHEN v.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN v.player_id END),
        COUNT(DISTINCT CASE WHEN v.ts <  DATE_FORMAT(CURRENT_DATE - INTERVAL 12 MONTH, '%Y-%m-01') THEN v.player_id END)
    FROM player_vpn_history v
    JOIN player p ON p.id = v.player_id AND p.status = 10
    WHERE v.ts >= DATE_FORMAT(CURRENT_DATE - INTERVAL 24 MONTH, '%Y-%m-01')
      AND v.ts <  DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
) t;
SQL,
  ],
  'P1' => [
    'group' => 'Player email lists',
    'title' => 'Players to email about the subscription offer (first send)',
    'description' => 'Active players of group 0 or 2 with at least 10 headshots, the last one in the last 2 years, without an active subscription. Contains player emails, usernames and full names, the full name is empty for players who did not give one.',
    'sql' => <<<'SQL'
SELECT p.email, p.username, p.fullname FROM player p JOIN headshot h ON h.player_id = p.id WHERE p.status = 10 AND p.academic IN (0,2) AND p.id NOT IN (SELECT player_id FROM player_subscription WHERE active = 1) GROUP BY p.id HAVING COUNT(*) >= 10 AND MAX(h.created_at) >= NOW() - INTERVAL 2 YEAR
SQL,
  ],
  'P2' => [
    'group' => 'Player email lists',
    'title' => 'Players to email about the subscription offer (5 Jan send)',
    'description' => 'Same as P1 without the subscription condition. Contains player emails, usernames and full names, the full name is empty for players who did not give one.',
    'sql' => <<<'SQL'
SELECT p.email, p.username, p.fullname FROM player p JOIN headshot h ON h.player_id = p.id WHERE p.status = 10 AND p.academic IN (0,2) GROUP BY p.id HAVING COUNT(*) >= 10 AND MAX(h.created_at) >= NOW() - INTERVAL 2 YEAR
SQL,
  ],
  'P3' => [
    'group' => 'Registrations and VPN activity',
    'title' => 'Monthly VPN connected players',
    'description' => 'Distinct players with a VPN connection in each month, the same count as the VPN connected players of the Business Results page.',
    'sql' => <<<'SQL'
SELECT DATE_FORMAT(ts, '%Y-%m') AS month, COUNT(DISTINCT player_id) AS vpn_players
FROM player_vpn_history
WHERE player_id IS NOT NULL
GROUP BY month
ORDER BY month
SQL,
  ],
];
