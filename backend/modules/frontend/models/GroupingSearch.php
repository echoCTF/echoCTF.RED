<?php

namespace app\modules\frontend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * GroupingSearch represents the model behind the search form of `app\modules\frontend\models\Grouping`.
 */
class GroupingSearch extends Grouping
{
  /**
   * @var string username or id of the owner
   */
  public $owner;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id'], 'integer'],
      [['name', 'long', 'short', 'icon', 'owner', 'pending_name'], 'safe'],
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
   *
   * @return ActiveDataProvider
   */
  public function search($params)
  {
    $query = Grouping::find()->joinWith(['owner'])->with(['owner.profile']);
    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => ['defaultOrder' => ['id' => SORT_ASC]],
    ]);
    $dataProvider->sort->attributes['id'] = ['asc' => ['grouping.id' => SORT_ASC], 'desc' => ['grouping.id' => SORT_DESC]];
    $dataProvider->sort->attributes['owner'] = ['asc' => ['player.username' => SORT_ASC], 'desc' => ['player.username' => SORT_DESC]];
    $dataProvider->sort->attributes['pending_name'] = [
      'asc' => ['grouping.pending_name' => SORT_ASC, 'grouping.pending_short' => SORT_ASC],
      'desc' => ['grouping.pending_name' => SORT_DESC, 'grouping.pending_short' => SORT_DESC],
    ];

    $this->load($params);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere(['grouping.id' => $this->id])
      ->andFilterWhere(['like', 'grouping.name', $this->name])
      ->andFilterWhere(['like', 'grouping.long', $this->long])
      ->andFilterWhere(['like', 'grouping.short', $this->short])
      ->andFilterWhere(['like', 'grouping.icon', $this->icon])
      ->andFilterWhere(['or', ['grouping.player_id' => ctype_digit((string) $this->owner) ? $this->owner : null], ['like', 'player.username', $this->owner]])
      ->andFilterWhere(['or', ['like', 'grouping.pending_name', $this->pending_name], ['like', 'grouping.pending_short', $this->pending_name]]);

    return $dataProvider;
  }
}
