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
  public $min_score;
  public $min_casts;

  public function rules()
  {
    return [
      [['id', 'player_id', 'target_id', 'min_score', 'min_casts'], 'integer'],
      [['bundle', 'verdict', 'review_status', 'username', 'target_name', 'started_at', 'ended_at'], 'safe'],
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
          'score',
          'casts',
          'verdict',
          'review_status',
          'started_at',
          'ended_at',
          'lifetime' => [
            'asc' => ['TIMESTAMPDIFF(SECOND, s.started_at, s.ended_at)' => SORT_ASC],
            'desc' => ['TIMESTAMPDIFF(SECOND, s.started_at, s.ended_at)' => SORT_DESC],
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
    if ($this->review_status === null || $this->review_status === '') {
      // deleted sessions are only listed when the status filter asks for them
      $query->andWhere(['<>', 's.review_status', 'deleted']);
    }
    $query->andFilterWhere(['like', 's.bundle', $this->bundle]);
    $query->andFilterWhere(['like', 's.started_at', $this->started_at]);
    $query->andFilterWhere(['like', 's.ended_at', $this->ended_at]);
    $query->andFilterWhere(['like', 'p.username', $this->username]);
    $query->andFilterWhere(['like', 't.name', $this->target_name]);
    if ($this->min_score !== null && $this->min_score !== '') {
      $query->andWhere(['>=', 's.score', (int)$this->min_score]);
    }
    if ($this->min_casts !== null && $this->min_casts !== '') {
      $query->andWhere(['>=', 's.casts', (int)$this->min_casts]);
    }
  }
}
