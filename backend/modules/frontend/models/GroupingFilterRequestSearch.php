<?php

namespace app\modules\frontend\models;

use yii\data\ActiveDataProvider;

/**
 * GroupingFilterRequestSearch represents the search form of GroupingFilterRequest.
 */
class GroupingFilterRequestSearch extends GroupingFilterRequest
{
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [[['grouping_id'], 'integer'], [['filter', 'value', 'status', 'created_at'], 'safe']];
  }

  /**
   * @param array $params
   * @return ActiveDataProvider
   */
  public function search($params)
  {
    $query = GroupingFilterRequest::find()->with(['grouping']);
    $dataProvider = new ActiveDataProvider(['query' => $query, 'sort' => ['defaultOrder' => ['id' => SORT_DESC]]]);
    $this->load($params);
    if (!$this->validate()) {
      return $dataProvider;
    }
    $query->andFilterWhere(['grouping_id' => $this->grouping_id, 'filter' => $this->filter, 'value' => $this->value, 'status' => $this->status]);
    $query->andFilterWhere(['like', 'created_at', $this->created_at]);
    return $dataProvider;
  }
}
