<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Search model for the audit pair grid and the review queue.
 * By default the unreviewed pairs with a verdict other than OK, by score.
 */
class AuditPairSearch extends AuditPair
{
  /** the value of the verdict filter for every verdict but OK */
  const NOT_OK = '!OK';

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
      [['verdict', 'review_status', 'username', 'target_name', 'sessions', 'score', 'started_at', 'ended_at', 'analyzed_at', 'lifetime', 'evidence_types'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return Model::scenarios();
  }

  private function baseQuery()
  {
    return AuditPair::find()->alias('s')->select(['s.*', 'lifetime' => new Expression(self::LIFETIME)])->joinWith(['player p', 'target t']);
  }

  public function search($params)
  {
    $query = $this->baseQuery();

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['score' => SORT_DESC, 'id' => SORT_ASC],
        'attributes' => [
          'id',
          'sessions',
          'score',
          'verdict',
          'evidence_types',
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

  private function applyFilters($query, $params)
  {
    $this->review_status = 'unreviewed';
    $this->verdict = self::NOT_OK;
    $this->load($params);
    if (!$this->validate()) {
      $query->where('0=1');
      return;
    }

    $query->andFilterWhere([
      's.id' => $this->id,
      's.player_id' => $this->player_id,
      's.target_id' => $this->target_id,
      's.review_status' => $this->review_status,
    ]);
    if ($this->verdict === self::NOT_OK) {
      $query->andWhere(['<>', 's.verdict', 'OK']);
    } else {
      $query->andFilterWhere(['s.verdict' => $this->verdict]);
    }
    AuditSession::leaveOutSuspended($query, 's.player_id');
    $query->andFilterWhere(['like', 's.started_at', $this->started_at]);
    $query->andFilterWhere(['like', 's.ended_at', $this->ended_at]);
    $query->andFilterWhere(['like', 's.analyzed_at', $this->analyzed_at]);
    $query->andFilterWhere(['like', 's.evidence_types', $this->evidence_types]);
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

  /**
   * @return \yii\db\ActiveQuery the pairs that wait for a review: the ones the grid lists by default, without the ones
   * with fewer commands than AuditPair::minCommands()
   */
  private static function queue()
  {
    $query = (new self())->matching([]);
    $min = AuditPair::minCommands();
    if ($min > 0) {
      $query->andWhere(['or', ['s.commands' => null], ['>=', 's.commands', $min]]);
    }
    return $query;
  }

  /**
   * @param int[] $skip ids of pairs to leave out
   * @return AuditPair|null the next pair of the queue, in the default order of the grid
   */
  public static function nextInQueue(array $skip = [])
  {
    return self::queue()->andFilterWhere(['not in', 's.id', $skip])
      ->orderBy(['s.score' => SORT_DESC, 's.id' => SORT_ASC])->limit(1)->one();
  }

  /**
   * @return int how many pairs wait for a review
   */
  public static function waiting()
  {
    return (int)self::queue()->count();
  }
}
