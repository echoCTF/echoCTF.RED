<?php

namespace app\modules\moderation\models;

use yii\data\ActiveDataProvider;

/**
 * Search model for the purged audit sessions grid.
 */
class AuditSessionDeletedSearch extends AuditSessionDeleted
{
  public function rules()
  {
    return [
      [['bundle', 'deleted_at'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return \yii\base\Model::scenarios();
  }

  public function search($params)
  {
    $query = $this->matching($params);
    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['deleted_at' => SORT_DESC],
        'attributes' => ['bundle', 'deleted_at'],
      ],
    ]);
    return $dataProvider;
  }

  /**
   * @return \yii\db\ActiveQuery the entries matching the filters in $params, not paginated
   */
  public function matching($params)
  {
    $query = AuditSessionDeleted::find();
    $this->load($params);
    if (!$this->validate()) {
      $query->where('0=1');
      return $query;
    }
    $query->andFilterWhere(['like', 'bundle', $this->bundle]);
    $query->andFilterWhere(['like', 'deleted_at', $this->deleted_at]);
    return $query;
  }
}
