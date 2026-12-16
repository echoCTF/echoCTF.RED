<?php

namespace app\modules\frontend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * GroupingLimitSearch represents the model behind the search form of `app\modules\frontend\models\GroupingLimit`.
 *
 * `player_count` is the number of active players in the grouping and `closed`
 * is 1 when new players can no longer be assigned to it, the same rules as
 * GroupingLimit::getPlayerCount() and GroupingLimit::getIsClosed().
 */
class GroupingLimitSearch extends GroupingLimit
{
  /** @var int|null active players in the grouping */
  public $player_count;

  /** @var int|null 1 when the grouping is closed, 0 when open */
  public $closed;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'grouping', 'max_players', 'player_count', 'closed', 'strict', 'notify_email', 'notify_discord'], 'integer'],
      [['product_id', 'admin_email', 'discord_webhook', 'warning_template', 'full_template', 'ends_at', 'notified_warning_at', 'notified_full_at', 'created_at', 'updated_at'], 'safe'],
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
    $players = '(SELECT COUNT(*) FROM player p WHERE p.academic=grouping_limit.grouping AND p.status IN (8,9,10))';
    $closed = "(IFNULL(grouping_limit.ends_at >= NOW(), 1) AND $players >= grouping_limit.max_players)";

    $query = GroupingLimitSearch::find()->select([
      'grouping_limit.*',
      'player_count' => $players,
      'closed' => $closed,
    ]);

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['grouping' => SORT_ASC],
        'attributes' => [
          'id', 'grouping', 'product_id', 'max_players', 'admin_email', 'discord_webhook', 'warning_template', 'full_template', 'ends_at', 'strict', 'notify_email', 'notify_discord', 'notified_warning_at', 'notified_full_at', 'created_at', 'updated_at',
          'player_count' => ['asc' => ['player_count' => SORT_ASC], 'desc' => ['player_count' => SORT_DESC]],
          'closed' => ['asc' => ['closed' => SORT_ASC], 'desc' => ['closed' => SORT_DESC]],
        ],
      ],
    ]);

    $this->load($params, $formName);

    if (!$this->validate()) {
      return $dataProvider;
    }

    $query->andFilterWhere([
      'grouping_limit.id' => $this->id,
      'grouping_limit.grouping' => $this->grouping,
      'grouping_limit.max_players' => $this->max_players,
      'grouping_limit.strict' => $this->strict,
      'grouping_limit.notify_email' => $this->notify_email,
      'grouping_limit.notify_discord' => $this->notify_discord,
    ]);
    $query->andFilterWhere(['like', 'grouping_limit.product_id', $this->product_id])
      ->andFilterWhere(['like', 'grouping_limit.admin_email', $this->admin_email])
      ->andFilterWhere(['like', 'grouping_limit.discord_webhook', $this->discord_webhook])
      ->andFilterWhere(['like', 'grouping_limit.warning_template', $this->warning_template])
      ->andFilterWhere(['like', 'grouping_limit.full_template', $this->full_template])
      ->andFilterWhere(['like', 'grouping_limit.ends_at', $this->ends_at])
      ->andFilterWhere(['like', 'grouping_limit.notified_warning_at', $this->notified_warning_at])
      ->andFilterWhere(['like', 'grouping_limit.notified_full_at', $this->notified_full_at])
      ->andFilterWhere(['like', 'grouping_limit.created_at', $this->created_at])
      ->andFilterWhere(['like', 'grouping_limit.updated_at', $this->updated_at]);
    if ($this->player_count !== null && $this->player_count !== '') {
      $query->andWhere("$players = :player_count", [':player_count' => (int) $this->player_count]);
    }
    if ($this->closed !== null && $this->closed !== '') {
      $query->andWhere("$closed = :closed", [':closed' => (int) $this->closed]);
    }

    return $dataProvider;
  }
}
