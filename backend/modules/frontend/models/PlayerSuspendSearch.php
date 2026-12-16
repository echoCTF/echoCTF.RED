<?php

namespace app\modules\frontend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * PlayerSuspendSearch represents the model behind the search form of `app\modules\frontend\models\PlayerSuspend`.
 */
class PlayerSuspendSearch extends PlayerSuspend
{
  public $player;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id'], 'integer'],
      [['message', 'reason', 'type', 'created_at', 'player'], 'safe'],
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
    $query = PlayerSuspend::find()->joinWith(['player']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['created_at' => SORT_DESC],
        'attributes' => [
          'created_at',
          'message',
          'reason',
          'type',
          'player' => [
            'asc' => ['player_suspend.player_id' => SORT_ASC],
            'desc' => ['player_suspend.player_id' => SORT_DESC],
          ],
        ],
      ],
    ]);

    $this->load($params);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere(['player_suspend.player_id' => $this->player_id, 'player_suspend.type' => $this->type]);
    $query->andFilterWhere(['like', 'player_suspend.message', $this->message])
      ->andFilterWhere(['like', 'player_suspend.reason', $this->reason])
      ->andFilterWhere(['like', 'player_suspend.created_at', $this->created_at]);
    $query->andFilterWhere(['or', ['like', 'player.id', $this->player], ['like', 'player.username', $this->player]]);

    return $dataProvider;
  }
}
