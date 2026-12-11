<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Search model for the audit pair grid.
 */
class AuditPairSearch extends AuditPair
{
  public $username;
  public $target_name;

  public function rules()
  {
    return [
      [['id', 'player_id', 'target_id'], 'integer'],
      [['verdict', 'review_status', 'username', 'target_name', 'sessions', 'score', 'started_at', 'ended_at', 'analyzed_at', 'stale'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return Model::scenarios();
  }

  public function search($params)
  {
    $query = AuditPair::find()->alias('s')->joinWith(['player p', 'target t']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['id' => SORT_DESC],
        'attributes' => [
          'id',
          'sessions',
          'score',
          'verdict',
          'review_status',
          'stale',
          'started_at',
          'ended_at',
          'analyzed_at',
          'username' => ['asc' => ['p.username' => SORT_ASC], 'desc' => ['p.username' => SORT_DESC]],
          'target_name' => ['asc' => ['t.name' => SORT_ASC], 'desc' => ['t.name' => SORT_DESC]],
        ],
      ],
    ]);

    $this->load($params);
    if (!$this->validate()) {
      $query->where('0=1');
      return $dataProvider;
    }

    $query->andFilterWhere([
      's.id' => $this->id,
      's.player_id' => $this->player_id,
      's.target_id' => $this->target_id,
      's.verdict' => $this->verdict,
      's.review_status' => $this->review_status,
      's.stale' => $this->stale,
    ]);
    $query->andFilterWhere(['like', 's.started_at', $this->started_at]);
    $query->andFilterWhere(['like', 's.ended_at', $this->ended_at]);
    $query->andFilterWhere(['like', 's.analyzed_at', $this->analyzed_at]);
    $query->andFilterWhere(['like', 'p.username', $this->username]);
    $query->andFilterWhere(['like', 't.name', $this->target_name]);
    // a number, or an operator and a number: 5, =5, >5, >=5, <5, <=5, !=5
    $query->andFilterCompare('s.sessions', $this->sessions);
    $query->andFilterCompare('s.score', $this->score);
    return $dataProvider;
  }
}
