<?php

namespace app\modules\activity\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\modules\activity\models\Stream;
use app\modules\frontend\models\Player;
use app\modules\gameplay\models\Treasure;
use app\modules\gameplay\models\Finding;

/**
 * StreamSearch represents the model behind the search form of `app\modules\activity\models\Stream`.
 */
class StreamSearch extends Stream
{
  public $player, $seconds_since_last;
  public $academic;
  /**
   * @var int restrict results to stream entries related to this target (issue #1913)
   */
  public $target_id;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'player_id', 'model_id', 'points', 'target_id'], 'integer'],
      [['player', 'player_id', 'model', 'title', 'message', 'pubtitle', 'pubmessage', 'ts', 'player', 'seconds_since_last', 'academic'], 'safe'],
      //[['player_id'], 'exist', 'skipOnError' => true, 'targetClass' => Player::class, 'targetAttribute' => ['player_id' => 'id']],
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
    $query = Stream::find()->select(['stream.*', 'TS_AGO(stream.ts) as ts_ago'])->joinWith(['player']);

    // add conditions that should always apply here

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
    ]);

    $this->load($params);

    if (!$this->validate()) {
      // uncomment the following line if you do not want to return any records when validation fails
      // $query->where('0=1');
      return $dataProvider;
    }

    $this->queryFilters($query);
    $this->dataProviderSort($dataProvider);
    return $dataProvider;
  }

  /**
   * Creates data provider instance with LAG() and search query applied
   *
   * @param array $params
   *
   * @return ActiveDataProvider
   */
  public function searchWithLag($params, $archived = false)
  {
    $query = $archived ? ArchivedStream::find()->alias('stream') : Stream::find();
    $query->joinWith(['player']);
    $query->select(['stream.*', new \yii\db\Expression('TIMESTAMPDIFF(SECOND, LAG(stream.ts) OVER (order by stream.ts), stream.ts) AS seconds_since_last'), 'TS_AGO(stream.ts) as ts_ago']);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
    ]);

    $this->load($params);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $this->queryFilters($query);
    //$query->andFilterWhere(['not in', 'stream.model', ['finding','badge']]);
    $this->dataProviderSort($dataProvider);
    $dataProvider->setSort([
      'defaultOrder' => ['id' => SORT_DESC],
      'attributes' => array_merge(
        $dataProvider->getSort()->attributes,
        [
          'player' => [
            'asc' => ['stream.player_id' => SORT_ASC],
            'desc' => ['stream.player_id' => SORT_DESC],
          ],
          'academic' => [
            'asc' => ['player.academic' => SORT_ASC],
            'desc' => ['player.academic' => SORT_DESC],
          ],

        ]
      )
    ]);
    return $dataProvider;
  }

  private function queryFilters($query)
  {
    // grid filtering conditions
    $query->andFilterWhere([
      'stream.id' => $this->id,
      'stream.player_id' => $this->player_id,
      'stream.model_id' => $this->model_id,
      'stream.points' => $this->points,
      'player.academic' => $this->academic,
    ]);

    $query->andFilterWhere(['like', 'stream.model', $this->model])
      ->andFilterWhere(['like', 'stream.ts', $this->ts])
      ->andFilterWhere(['like', 'stream.title', $this->title])
      ->andFilterWhere(['like', 'stream.message', $this->message])
      ->andFilterWhere(['like', 'stream.pubtitle', $this->pubtitle])
      ->andFilterWhere(['like', 'stream.pubmessage', $this->pubmessage]);
    $query->andFilterWhere(['like', 'player.username', $this->player]);

    // Issue #1913: restrict the results to stream entries related to a
    // specific target. Headshots and activated writeups reference the target
    // directly (model_id=target_id), while treasure and finding entries
    // reference records that belong to the target (model_id = their own id).
    if ($this->target_id !== null && $this->target_id !== '') {
      $query->andFilterWhere(['or',
        ['and', ['stream.model' => 'treasure'], ['in', 'stream.model_id', Treasure::find()->select('id')->where(['target_id' => $this->target_id])]],
        ['and', ['stream.model' => 'finding'], ['in', 'stream.model_id', Finding::find()->select('id')->where(['target_id' => $this->target_id])]],
        ['and', ['stream.model' => 'headshot'], ['stream.model_id' => $this->target_id]],
        ['and', ['stream.model' => 'player_target_help'], ['stream.model_id' => $this->target_id]],
      ]);
    }
  }

  private function dataProviderSort($dataProvider)
  {
    $dataProvider->setSort([
      'defaultOrder' => ['id' => SORT_DESC],
      'attributes' => array_merge(
        $dataProvider->getSort()->attributes,
        [
          'seconds_since_last' => [
            'asc' => ['seconds_since_last' => SORT_ASC],
            'desc' => ['seconds_since_last' => SORT_DESC],
          ],
          'academic' => [
            'asc' => ['player.academic' => SORT_ASC],
            'desc' => ['player.academic' => SORT_DESC],
          ],

        ]
      ),
    ]);
  }
}
