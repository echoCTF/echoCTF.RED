<?php

namespace app\modules\frontend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * PlayerBandwidthExclusionSearch represents the model behind the search form of `app\modules\frontend\models\PlayerBandwidthExclusion`.
 */
class PlayerBandwidthExclusionSearch extends PlayerBandwidthExclusion
{
  public $username;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id'], 'integer'],
      [['username'], 'filter', 'filter' => 'trim'],
      [['created_at', 'username'], 'safe'],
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

  public function attributes()
  {
    return array_merge(parent::attributes(), ['username']);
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
    $query = PlayerBandwidthExclusion::find()->joinWith(['player']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
    ]);

    $this->load($params, $formName);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere(['player_bandwidth_exclusion.player_id' => $this->player_id]);
    $query->andFilterWhere(['like', 'player.username', $this->username]);
    $query->andFilterWhere(['like', 'player_bandwidth_exclusion.created_at', $this->created_at]);

    $dataProvider->setSort([
      'attributes' => array_merge(
        $dataProvider->getSort()->attributes,
        [
          'username' => [
            'asc' => ['player.username' => SORT_ASC],
            'desc' => ['player.username' => SORT_DESC],
          ],
        ]
      ),
    ]);

    return $dataProvider;
  }
}
