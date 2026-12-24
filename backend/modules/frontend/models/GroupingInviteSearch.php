<?php

namespace app\modules\frontend\models;

use yii\data\ActiveDataProvider;

/**
 * GroupingInviteSearch represents the search form of GroupingInvite.
 */
class GroupingInviteSearch extends GroupingInvite
{
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [[['grouping_id', 'single_use', 'uses'], 'integer'], [['token', 'created_at'], 'safe']];
  }

  /**
   * @param array $params
   * @return ActiveDataProvider
   */
  public function search($params)
  {
    $query = GroupingInvite::find()->with(['grouping']);
    $dataProvider = new ActiveDataProvider(['query' => $query, 'sort' => ['defaultOrder' => ['id' => SORT_DESC]]]);
    $this->load($params);
    if (!$this->validate()) {
      return $dataProvider;
    }
    $query->andFilterWhere(['grouping_id' => $this->grouping_id, 'single_use' => $this->single_use, 'uses' => $this->uses]);
    // the link column accepts the whole link or the token
    $query->andFilterWhere(['like', 'token', basename(trim((string) $this->token))]);
    $query->andFilterWhere(['like', 'created_at', $this->created_at]);
    return $dataProvider;
  }
}
