<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Search model of the matches grid. By default the unreviewed matches, the last changed first.
 */
class AuditMatchSearch extends AuditMatch
{
  public $username;
  public $username_b;
  public $target_name;

  public function rules()
  {
    return [
      [['id', 'nbundles', 'shared', 'overlap'], 'integer'],
      [['kind', 'username', 'username_b', 'target_name', 'review_status', 'updated_at'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return Model::scenarios();
  }

  protected function baseQuery()
  {
    return AuditMatch::ofPlayers('m.')->alias('m')->joinWith(['player p', 'playerB b', 'target t']);
  }

  public function search($params)
  {
    $query = $this->baseQuery();
    $sort = ['defaultOrder' => ['updated_at' => SORT_DESC, 'id' => SORT_ASC], 'attributes' => []];
    $columns = ['id' => 'm.id', 'kind' => 'm.kind', 'username' => 'p.username', 'username_b' => 'b.username', 'target_name' => 't.name',
      'shared' => 'm.shared', 'overlap' => 'm.overlap', 'nbundles' => 'm.nbundles', 'review_status' => 'm.review_status', 'updated_at' => 'm.updated_at'];
    foreach ($columns as $name => $column) {
      $sort['attributes'][$name] = ['asc' => [$column => SORT_ASC], 'desc' => [$column => SORT_DESC]];
    }
    $dataProvider = new ActiveDataProvider(['query' => $query, 'sort' => $sort]);
    $this->applyFilters($query, $params);
    return $dataProvider;
  }

  /**
   * @return \yii\db\ActiveQuery the matches of the filters, on all pages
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
      $query->andWhere('0=1');
      return;
    }
    $query->andFilterWhere([
      'm.id' => $this->id,
      'm.kind' => $this->kind,
      'm.nbundles' => $this->nbundles,
      'm.shared' => $this->shared,
      'm.overlap' => $this->overlap,
      'm.review_status' => $this->review_status,
    ]);
    $query->andFilterWhere(['like', 'p.username', $this->username])
      ->andFilterWhere(['like', 'b.username', $this->username_b])
      ->andFilterWhere(['like', 't.name', $this->target_name])
      ->andFilterWhere(['like', 'm.updated_at', $this->updated_at]);
  }
}
