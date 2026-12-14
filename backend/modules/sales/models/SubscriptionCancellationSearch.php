<?php

namespace app\modules\sales\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * SubscriptionCancellationSearch represents the model behind the search form of `app\modules\sales\models\SubscriptionCancellation`.
 */
class SubscriptionCancellationSearch extends SubscriptionCancellation
{
  public $username;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'player_id'], 'integer'],
      [['subscription_id', 'reason', 'feedback', 'comment', 'created_at', 'updated_at', 'username'], 'safe'],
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
    $query = SubscriptionCancellation::find()->joinWith(['player']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
    ]);

    $this->load($params);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere([
      'subscription_cancellation.id' => $this->id,
      'subscription_cancellation.player_id' => $this->player_id,
    ]);

    $query->andFilterWhere(['like', 'player.username', $this->username])
      ->andFilterWhere(['like', 'subscription_cancellation.subscription_id', $this->subscription_id])
      ->andFilterWhere(['like', 'subscription_cancellation.reason', $this->reason])
      ->andFilterWhere(['like', 'subscription_cancellation.feedback', $this->feedback])
      ->andFilterWhere(['like', 'subscription_cancellation.comment', $this->comment])
      ->andFilterWhere(['like', 'subscription_cancellation.created_at', $this->created_at])
      ->andFilterWhere(['like', 'subscription_cancellation.updated_at', $this->updated_at]);

    $dataProvider->setSort([
      'defaultOrder' => ['updated_at' => SORT_DESC, 'id' => SORT_DESC],
      'attributes' => [
        'id' => ['asc' => ['subscription_cancellation.id' => SORT_ASC], 'desc' => ['subscription_cancellation.id' => SORT_DESC]],
        'subscription_id',
        'reason',
        'feedback',
        'created_at' => ['asc' => ['subscription_cancellation.created_at' => SORT_ASC], 'desc' => ['subscription_cancellation.created_at' => SORT_DESC]],
        'updated_at' => ['asc' => ['subscription_cancellation.updated_at' => SORT_ASC], 'desc' => ['subscription_cancellation.updated_at' => SORT_DESC]],
        'username' => [
          'asc' => ['player.username' => SORT_ASC],
          'desc' => ['player.username' => SORT_DESC],
        ],
      ],
    ]);

    return $dataProvider;
  }
}
