<?php

use yii\db\Migration;

/**
 * Handles the creation of the table `{{%saved_query}}`.
 *
 * The saved queries of the Sales, Saved Queries page used to be the fixed list
 * of backend/modules/sales/queries.php. They are rows of this table now, so new
 * ones can be added, edited and deleted from the backend. `id` is the key shown
 * on the page and used by the promo campaigns (P1, Y3, ...), `query_group` the
 * heading the query is listed under, `sort_order` the order of the page.
 *
 * The queries of queries.php (plus B5, C4, P4, S1 and S2, added here) are copied into the table once, when it is
 * created. The file is not read after that.
 */
class m261216_150000_create_saved_query_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%saved_query}}', [
      'id' => $this->string(16)->notNull(),
      'query_group' => $this->string(100)->notNull(),
      'title' => $this->string(255)->notNull(),
      'description' => $this->text()->null(),
      'query_sql' => $this->text()->notNull(),
      'sort_order' => $this->integer()->notNull()->defaultValue(0),
      'created_at' => $this->datetime()->null(),
      'updated_at' => $this->datetime()->null(),
      'PRIMARY KEY(id)',
    ]);

    $file = __DIR__ . '/../modules/sales/queries.php';
    $rows = [];
    $order = 0;
    if (is_file($file)) {
      foreach (require $file as $id => $query) {
        $rows[] = [$id, $query['group'], $query['title'], $query['description'] ?? null, str_replace('SELECT p.email, p.username,', 'SELECT p.id AS player_id, p.email, p.username,', trim($query['sql'])), ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
      }
    }
    // queries added after the table was created
    $rows[] = ['B5', 'Machine popularity', 'New machines per month', 'The number of targets created in each month (`target.created_at`), to compare with the monthly activity queries. The row with an empty month holds the targets that have no creation date, the old ones.', <<<'SQL'
SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS new_targets
FROM target
GROUP BY month
ORDER BY month
SQL
      , ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
    $rows[] = ['C4', 'Registrations and VPN activity', 'Suspended accounts by creation month', 'Players with status 1 (suspended) by the month the account was created, and how many of them ever had a headshot (`with_headshot`) or a VPN history record (`with_vpn`). It shows whether the suspended accounts were ever used.', <<<'SQL'
SELECT DATE_FORMAT(p.created, '%Y-%m') AS month,
    COUNT(*) AS suspended,
    SUM(EXISTS(SELECT 1 FROM headshot h WHERE h.player_id = p.id)) AS with_headshot,
    SUM(EXISTS(SELECT 1 FROM player_vpn_history v WHERE v.player_id = p.id)) AS with_vpn
FROM player p
WHERE p.status = 1
GROUP BY month
ORDER BY month
SQL
      , ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
    $rows[] = ['P4', 'Player email lists', 'Former subscribers to email about coming back', 'Players of group 0 or 2 whose subscription is not active (the staff subscription sub_vip excluded) and who have at least one succeeded payment in player_payment_history. A player has one subscription row, so each player is listed once. Contains player ids, emails, usernames and full names, the full name is empty for players who did not give one.', <<<'SQL'
SELECT p.id AS player_id, p.email, p.username, p.fullname
FROM player p
JOIN player_subscription ps ON ps.player_id = p.id
WHERE p.status = 10
  AND p.academic IN (0,2)
  AND ps.active = 0
  AND ps.subscription_id <> 'sub_vip'
  AND EXISTS (SELECT 1 FROM player_payment_history h WHERE h.player_id = p.id)
SQL
      , ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
    $rows[] = ['S1', 'Subscription cancellations', 'Cancellation reasons by month', 'Cancellations stored in subscription_cancellation (Sales, Subscription Cancellations) by month, Stripe reason and the feedback the player chose. reason payment_failed means Stripe canceled after failed payments; feedback and comment exist only when the player canceled explicitly. The table is filled by ./backend/yii sales/pull-cancellations and by the Stripe webhook.', <<<'SQL'
SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
    COALESCE(reason, 'none') AS reason,
    COALESCE(feedback, 'none') AS feedback,
    COUNT(*) AS cancellations
FROM subscription_cancellation
GROUP BY month, reason, feedback
ORDER BY month, cancellations DESC
SQL
      , ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
    $rows[] = ['S2', 'Subscription cancellations', 'Cancellation comments', 'The free text comment players wrote when canceling, newest first, with the reason and feedback. Contains player usernames.', <<<'SQL'
SELECT sc.created_at, p.username, sc.reason, sc.feedback, sc.comment
FROM subscription_cancellation sc
JOIN player p ON p.id = sc.player_id
WHERE sc.comment IS NOT NULL AND sc.comment <> ''
ORDER BY sc.created_at DESC
SQL
      , ++$order, new \yii\db\Expression('NOW()'), new \yii\db\Expression('NOW()')];
    $this->batchInsert('{{%saved_query}}', ['id', 'query_group', 'title', 'description', 'query_sql', 'sort_order', 'created_at', 'updated_at'], $rows);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%saved_query}}');
  }
}
