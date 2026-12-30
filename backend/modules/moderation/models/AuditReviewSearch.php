<?php

namespace app\modules\moderation\models;

use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Search model of the review queue: the pairs with the headshot of the player on the target.
 * By default the unreviewed pairs with a verdict other than OK, headshots first, then by score.
 */
class AuditReviewSearch extends AuditPairSearch
{
  /** the value of the verdict filter for every verdict but OK */
  const NOT_OK = '!OK';

  public function rules()
  {
    return array_merge(parent::rules(), [[['headshot', 'evidence_types'], 'safe']]);
  }

  protected function baseQuery()
  {
    $query = parent::baseQuery();
    return $query->addSelect(['headshot' => new Expression('CASE WHEN h.player_id IS NULL THEN 0 ELSE 1 END')])
      ->leftJoin(['h' => 'headshot'], 'h.player_id = s.player_id AND h.target_id = s.target_id');
  }

  public function search($params)
  {
    $query = $this->baseQuery();
    $sort = ['defaultOrder' => ['headshot' => SORT_DESC, 'score' => SORT_DESC, 'id' => SORT_ASC]];
    $columns = ['id' => 's.id', 'sessions' => 's.sessions', 'score' => 's.score', 'verdict' => 's.verdict', 'review_status' => 's.review_status',
      'started_at' => 's.started_at', 'ended_at' => 's.ended_at', 'analyzed_at' => 's.analyzed_at', 'evidence_types' => 's.evidence_types',
      'lifetime' => 'lifetime', 'headshot' => 'headshot', 'username' => 'p.username', 'target_name' => 't.name'];
    foreach ($columns as $name => $column) {
      $sort['attributes'][$name] = ['asc' => [$column => SORT_ASC], 'desc' => [$column => SORT_DESC]];
    }

    $dataProvider = new ActiveDataProvider(['query' => $query, 'sort' => $sort]);
    $this->applyFilters($query, $params);
    return $dataProvider;
  }

  public function matching($params)
  {
    $query = $this->baseQuery();
    $this->applyFilters($query, $params);
    return $query;
  }

  protected function applyFilters($query, $params)
  {
    // the parent applies every filter but these, verdict has one value more
    $form = $params[$this->formName()] ?? [];
    $verdict = array_key_exists('verdict', $form) ? (string)$form['verdict'] : self::NOT_OK;
    $form['verdict'] = '';
    parent::applyFilters($query, [$this->formName() => $form]);
    $this->verdict = $verdict;

    if ($verdict === self::NOT_OK) {
      $query->andWhere(['<>', 's.verdict', 'OK']);
    } else {
      $query->andFilterWhere(['s.verdict' => $verdict]);
    }
    $query->andFilterWhere(['like', 's.evidence_types', $this->evidence_types]);
    self::leaveOutShort($query, 's.');
    if ((string)$this->headshot === '1') {
      $query->andWhere(['not', ['h.player_id' => null]]);
    } elseif ((string)$this->headshot === '0') {
      $query->andWhere(['h.player_id' => null]);
    }
  }

  /**
   * @return array the condition of the pairs to look at: a verdict other than OK or commands of a writeup
   */
  private static function flagged($alias = '')
  {
    return ['or', ['<>', $alias . 'verdict', 'OK'], ['not', [$alias . 'writeup_matches' => null]]];
  }

  /**
   * The unreviewed pairs with fewer commands than AuditPair::minCommands() are not part of the queue
   */
  private static function leaveOutShort($query, $alias = '')
  {
    $min = AuditPair::minCommands();
    if ($min > 0) {
      $query->andWhere(['or', ['<>', $alias . 'review_status', 'unreviewed'], [$alias . 'commands' => null], ['>=', $alias . 'commands', $min]]);
    }
    return $query;
  }

  /**
   * @param int[] $skip ids of pairs to leave out
   * @return AuditPair|null the next pair of the queue, in the default filter and order
   */
  public static function nextInQueue(array $skip = [])
  {
    return (new static())->matching([])->andFilterWhere(['not in', 's.id', $skip])
      ->orderBy(['headshot' => SORT_DESC, 's.score' => SORT_DESC, 's.id' => SORT_ASC])->limit(1)->one();
  }

  /**
   * @return int how many pairs wait for a review
   */
  public static function waiting()
  {
    $query = AuditPair::find()->where(['review_status' => 'unreviewed'])->andWhere(self::flagged());
    return (int)self::leaveOutShort(AuditSession::leaveOutSuspended($query))->count();
  }
}
