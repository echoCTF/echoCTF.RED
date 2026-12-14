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

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'player_id'], 'integer'],
      [['type', 'price_id', 'created_at', 'username'], 'safe'],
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
    $query = SubscriptionEvent::find()->joinWith(['player']);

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
      ->andFilterWhere(['like', 'subscription_event.created_at', $this->created_at]);

    $dataProvider->setSort([
      'defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC],
      'attributes' => [
        'id' => ['asc' => ['subscription_event.id' => SORT_ASC], 'desc' => ['subscription_event.id' => SORT_DESC]],
        'type',
        'price_id',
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
