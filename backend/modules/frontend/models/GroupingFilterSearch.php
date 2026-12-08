<?php

namespace app\modules\frontend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * GroupingFilterSearch represents the model behind the search form of `app\modules\frontend\models\GroupingFilter`.
 */
class GroupingFilterSearch extends GroupingFilter
{
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'grouping', 'priority'], 'integer'],
      [['name', 'filter', 'value'], 'safe'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function scenarios()
  {
    // bypass scenarios() implementation in the parent class
    return Model::scenarios();
  }

  /**
   * Creates data provider instance with search query applied
   *
   * @param array $params
   * @param string|null $formName Form name to be used into `->load()` method.
   *
   * @return ActiveDataProvider
   */
  public function search($params, $formName = null)
  {
    $query = GroupingFilter::find();

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => ['defaultOrder' => ['priority' => SORT_ASC, 'id' => SORT_ASC]],
    ]);

    $this->load($params, $formName);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere([
      'id' => $this->id,
      'filter' => $this->filter,
      'grouping' => $this->grouping,
      'priority' => $this->priority,
    ]);
    $query->andFilterWhere(['like', 'name', $this->name]);
    $query->andFilterWhere(['like', 'value', $this->value]);

    return $dataProvider;
  }
}
