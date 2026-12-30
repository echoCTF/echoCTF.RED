<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Search model for the audit session grid.
 */
class AuditSessionSearch extends AuditSession
{
  public $username;
  public $target_name;
  /** @var string|null text that a command of the story holds, from the box above the grid */
  public $command;
  /** @var bool list the deleted sessions too when there is no status filter, not set from the request */
  public $with_deleted = false;
  /** @var bool list the sessions of suspended and deleted players too, not set from the request */
  public $with_suspended = false;

  public function rules()
  {
    return [
      [['id', 'player_id', 'target_id'], 'integer'],
      [['command'], 'string'],
      [['bundle', 'verdict', 'review_status', 'username', 'target_name', 'started_at', 'ended_at', 'score', 'casts', 'lifetime', 'bundle_version'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return Model::scenarios();
  }

  public function search($params)
  {
    $query = AuditSession::find()->alias('s')->joinWith(['player p', 'target t']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['id' => SORT_DESC],
        'attributes' => [
          'id',
          'bundle',
          'bundle_version',
          'score',
          'casts',
          'verdict',
          'review_status',
          'started_at',
          'ended_at',
          'lifetime' => [
            'asc' => ['s.lifetime' => SORT_ASC],
            'desc' => ['s.lifetime' => SORT_DESC],
          ],
          'analyzed_at',
          'username' => ['asc' => ['p.username' => SORT_ASC], 'desc' => ['p.username' => SORT_DESC]],
          'target_name' => ['asc' => ['t.name' => SORT_ASC], 'desc' => ['t.name' => SORT_DESC]],
        ],
      ],
    ]);

    $this->applyFilters($query, $params);
    return $dataProvider;
  }

  /**
   * @return \yii\db\ActiveQuery the sessions matching the filters in $params, not paginated
   */
  public function matching($params)
  {
    $query = AuditSession::find()->alias('s')->joinWith(['player p', 'target t']);
    $this->applyFilters($query, $params);
    return $query;
  }

  private function applyFilters($query, $params)
  {
    $this->review_status = 'unreviewed';
    $this->load($params);
    if (!$this->validate()) {
      $query->where('0=1');
      return;
    }

    $query->andFilterWhere([
      's.id' => $this->id,
      's.player_id' => $this->player_id,
      's.target_id' => $this->target_id,
      's.verdict' => $this->verdict,
      's.review_status' => $this->review_status,
    ]);
    if (!$this->with_deleted && ($this->review_status === null || $this->review_status === '')) {
      // deleted sessions are only listed when the status filter asks for them
      $query->andWhere(['<>', 's.review_status', 'deleted']);
    }
    if (!$this->with_suspended) {
      AuditSession::leaveOutSuspended($query, 's.player_id', 's.story');
    }
    $query->andFilterWhere(['like', 's.bundle', $this->bundle]);
    $query->andFilterWhere(['like', 's.started_at', $this->started_at]);
    $query->andFilterWhere(['like', 's.ended_at', $this->ended_at]);
    $query->andFilterWhere(['like', 'p.username', $this->username]);
    $query->andFilterWhere(['like', 't.name', $this->target_name]);
    if ((string)$this->command !== '') {
      $query->andWhere(AuditSession::commandContains('s.story', $this->command));
    }
    // a number, or an operator and a number: 5, =5, >5, >=5, <5, <=5, !=5
    $query->andFilterCompare('s.bundle_version', $this->bundle_version);
    $query->andFilterCompare('s.lifetime', $this->lifetime);
    $query->andFilterCompare('s.casts', $this->casts);
    $query->andFilterCompare('s.score', $this->score);
  }
}
