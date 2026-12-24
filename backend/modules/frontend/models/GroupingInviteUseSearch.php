<?php

namespace app\modules\frontend\models;

use yii\data\ActiveDataProvider;

/**
 * GroupingInviteUseSearch represents the search form of GroupingInviteUse.
 */
class GroupingInviteUseSearch extends GroupingInviteUse
{
  /**
   * @var int grouping of the invite
   */
  public $grouping_id;

  /**
   * @var string username or id of the player
   */
  public $player;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [[['id', 'invite_id', 'grouping_id'], 'integer'], [['player', 'used_at'], 'safe']];
  }

  /**
   * @param array $params
   * @return ActiveDataProvider
   */
  public function search($params)
  {
    $query = GroupingInviteUse::find()->joinWith(['invite.grouping', 'player'])->with(['player.profile']);
    $dataProvider = new ActiveDataProvider(['query' => $query, 'sort' => ['defaultOrder' => ['id' => SORT_DESC]]]);
    $dataProvider->sort->attributes['id'] = ['asc' => ['grouping_invite_use.id' => SORT_ASC], 'desc' => ['grouping_invite_use.id' => SORT_DESC]];
    $dataProvider->sort->attributes['grouping_id'] = ['asc' => ['grouping_invite.grouping_id' => SORT_ASC], 'desc' => ['grouping_invite.grouping_id' => SORT_DESC]];
    $dataProvider->sort->attributes['player'] = ['asc' => ['player.username' => SORT_ASC], 'desc' => ['player.username' => SORT_DESC]];
    $this->load($params);
    if (!$this->validate()) {
      return $dataProvider;
    }
    $query->andFilterWhere([
      'grouping_invite_use.id' => $this->id,
      'invite_id' => $this->invite_id,
      'grouping_invite.grouping_id' => $this->grouping_id,
    ]);
    $query->andFilterWhere(['like', 'used_at', $this->used_at]);
    $query->andFilterWhere(['or', ['grouping_invite_use.player_id' => ctype_digit((string) $this->player) ? $this->player : null], ['like', 'player.username', $this->player]]);
    return $dataProvider;
  }
}
