<?php

namespace app\modules\sales\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * SubscriptionEventSearch represents the model behind the search form of `app\modules\sales\models\SubscriptionEvent`.
 */
class SubscriptionEventSearch extends SubscriptionEvent
{
  public $username;
  public $product;
  public $cost;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'player_id'], 'integer'],
      [['type', 'price_id', 'created_at', 'username', 'product'], 'safe'],
      ['cost', 'match', 'pattern' => '/^\s*(<>|<=|>=|<|>|=)?\s*\d+([.,]\d+)?\s*$/', 'message' => 'Cost must be a number, optionally after one of <, >, <=, >=, <>, =.'],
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
   * @return ActiveDataProvider
   */
  public function search($params)
  {
    $query = SubscriptionEvent::find()->joinWith(['player', 'price.product']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
    ]);

    $this->load($params);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere([
      'subscription_event.id' => $this->id,
      'subscription_event.player_id' => $this->player_id,
      'subscription_event.type' => $this->type,
    ]);

    $query->andFilterWhere(['like', 'player.username', $this->username])
      ->andFilterWhere(['like', 'subscription_event.price_id', $this->price_id])
      ->andFilterWhere(['like', 'product.name', $this->product]);

    // cost is given in currency units (5 or 5.50) and compared with the price amount, which is stored in cents
    if (trim((string) $this->cost) !== '') {
      preg_match('/^\s*(<>|<=|>=|<|>|=)?\s*(\d+(?:[.,]\d+)?)\s*$/', $this->cost, $m);
      $query->andFilterCompare('price.unit_amount', ($m[1] !== '' ? $m[1] : '=') . (int) round(((float) str_replace(',', '.', $m[2])) * 100));
    }

    // created_at accepts a compare operator (<, >, <=, >=, <>, =), without one it matches as a partial date
    $created = trim((string) $this->created_at);
    if (preg_match('/^(<>|<=|>=|<|>|=)/', $created)) {
      $query->andFilterCompare('subscription_event.created_at', $created);
    } else {
      $query->andFilterWhere(['like', 'subscription_event.created_at', $created]);
    }

    $dataProvider->setSort([
      'defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC],
      'attributes' => [
        'id' => ['asc' => ['subscription_event.id' => SORT_ASC], 'desc' => ['subscription_event.id' => SORT_DESC]],
        'type',
        'price_id',
        'product' => ['asc' => ['product.name' => SORT_ASC], 'desc' => ['product.name' => SORT_DESC]],
        'cost' => ['asc' => ['price.unit_amount' => SORT_ASC], 'desc' => ['price.unit_amount' => SORT_DESC]],
        'created_at' => ['asc' => ['subscription_event.created_at' => SORT_ASC], 'desc' => ['subscription_event.created_at' => SORT_DESC]],
        'username' => [
          'asc' => ['player.username' => SORT_ASC],
          'desc' => ['player.username' => SORT_DESC],
        ],
      ],
    ]);

    return $dataProvider;
  }
}
