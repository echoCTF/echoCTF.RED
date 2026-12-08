<?php

namespace app\modules\game\models;

/**
 * This is the ActiveQuery class for [[Headshot]].
 *
 * @see Headshot
 */
class HeadshotQuery extends \yii\db\ActiveQuery
{

  public function timed()
  {
    return $this->joinWith(['target'])->andWhere(['t.timer' => 1])->andWhere(['>', 'headshot.timer', 0]);
  }

  public function forTeam($id)
  {
    return $this->andWhere('headshot.player_id IN (SELECT player_id FROM team_player WHERE team_id=:id)',[':id'=>$id]);
  }

  public function target_avg_time($target_id)
  {
    return $this->addSelect(['*', 'avg(headshot.timer) as average'])->andWhere(['target_id' => $target_id]);
  }
  /**
   * The median and the typical range (25th to 75th percentile) of the solve times of a target.
   * Only solves with a timer are counted, and players that asked for help on the target are left out.
   * The result is cached for 60 seconds.
   *
   * @param int $target_id the target
   * @return array|null p25, p50 (the median) and p75 in seconds, null when the target has fewer than 3 such solves
   */
  public function solveTimeRange($target_id)
  {
    $row = \Yii::$app->db->createCommand('
      select distinct p25, p50, p75 from (
        select
          PERCENTILE_CONT(0.25) WITHIN GROUP (ORDER BY h.timer) OVER () as p25,
          PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY h.timer) OVER () as p50,
          PERCENTILE_CONT(0.75) WITHIN GROUP (ORDER BY h.timer) OVER () as p75,
          COUNT(*) OVER () as n
        from headshot as h
        left join player_target_help as pth on pth.player_id=h.player_id and pth.target_id=h.target_id
        where h.target_id=:target_id and h.timer>0 and pth.player_id is null
      ) as r where n>=3', [':target_id' => (int) $target_id])->cache(60)->queryOne();
    return $row === false ? null : $row;
  }

  public function player_avg_time($player_id)
  {
    return $this->addSelect(['*', 'avg(headshot.timer) as average'])->andWhere(['player_id' => $player_id]);
  }

  public function academic($academic)
  {
    if (\Yii::$app->sys->academic_grouping !== false)
      return $this->joinWith(['player'])->andWhere(['player.academic' => $academic,'player.status'=>\app\models\Player::STATUS_ACTIVE]);
    return $this->joinWith(['player'])->andWhere(['player.status'=>\app\models\Player::STATUS_ACTIVE]);
  }

  public function mine()
  {
    return $this->andWhere(['player_id' => \Yii::$app->user->id]);
  }

  public function last()
  {
    return $this->orderBy(['created_at' => SORT_DESC])->limit(1);
  }

  /**
   * {@inheritdoc}
   * @return Headshot[]|array
   */
  public function all($db = null)
  {

    return parent::all($db);
  }

  /**
   * {@inheritdoc}
   * @return Headshot|array|null
   */
  public function one($db = null)
  {
    return parent::one($db);
  }
}
