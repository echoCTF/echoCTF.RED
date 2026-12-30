<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Search model for the audit pair grid.
 */
class AuditPairSearch extends AuditPair
{
  /** the total lifetime of the sessions of the pair, the deleted ones too */
  const LIFETIME = '(SELECT SUM(x.lifetime) FROM audit_session x WHERE x.player_id = s.player_id AND x.target_id = s.target_id)';

  public $username;
  public $target_name;
  /** @var string|null text that a command of the story holds, from the box above the grid */
  public $command;

  public function rules()
  {
    return [
      [['id', 'player_id', 'target_id'], 'integer'],
      [['command'], 'string'],
      [['verdict', 'review_status', 'username', 'target_name', 'sessions', 'score', 'started_at', 'ended_at', 'analyzed_at', 'lifetime'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return Model::scenarios();
  }

  protected function baseQuery()
  {
    return AuditPair::find()->alias('s')->select(['s.*', 'lifetime' => new Expression(self::LIFETIME)])->joinWith(['player p', 'target t']);
  }

  public function search($params)
  {
    $query = $this->baseQuery();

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
          'started_at',
          'ended_at',
          'analyzed_at',
          'lifetime',
          'username' => ['asc' => ['p.username' => SORT_ASC], 'desc' => ['p.username' => SORT_DESC]],
          'target_name' => ['asc' => ['t.name' => SORT_ASC], 'desc' => ['t.name' => SORT_DESC]],
        ],
      ],
    ]);

    $this->applyFilters($query, $params);
    return $dataProvider;
  }

  /**
   * @return \yii\db\ActiveQuery the pairs matching the filters in $params, not paginated
   */
  public function matching($params)
  {
    $query = $this->baseQuery();
    $this->applyFilters($query, $params);
    return $query;
  }

  protected function applyFilters($query, $params)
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
    AuditSession::leaveOutSuspended($query, 's.player_id');
    $query->andFilterWhere(['like', 's.started_at', $this->started_at]);
    $query->andFilterWhere(['like', 's.ended_at', $this->ended_at]);
    $query->andFilterWhere(['like', 's.analyzed_at', $this->analyzed_at]);
    $query->andFilterWhere(['like', 'p.username', $this->username]);
    $query->andFilterWhere(['like', 't.name', $this->target_name]);
    if ((string)$this->command !== '') {
      $query->andWhere(AuditSession::commandContains('s.story', $this->command));
    }
    // a number, or an operator and a number: 5, =5, >5, >=5, <5, <=5, !=5
    $query->andFilterCompare('s.sessions', $this->sessions);
    $query->andFilterCompare('s.score', $this->score);
    $query->andFilterCompare(self::LIFETIME, $this->lifetime);
  }
}
