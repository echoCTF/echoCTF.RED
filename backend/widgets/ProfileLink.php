<?php

namespace app\widgets;

use Yii;
use app\modules\frontend\models\Profile;

/**
 * Profile Link widget renders link to a player profile based on one of:
 * email, profile_id, player_id, username
 * Requires at least one of the keys to be provided.
 *
 * When only email, profile_id or player_id is provided, the username is
 * fetched automatically from the matching player profile.
 *
 * @author Pantelis Roditis <proditis@echothrust.com>
 */
class ProfileLink extends \yii\bootstrap5\Widget
{
  /**
   * @var string the email (optional)
   */
  public $email;
  /**
   * @var string the profile_id (optional)
   */
  public $profile_id;

  /**
   * @var string the player_id (optional)
   */
  public $player_id;

  /**
   * @var string the username (optional)
   */
  public $username;

  /**
   * @var boolean include actions with the link?
   */
  public $actions = false;

  /**
   * {@inheritdoc}
   */
  public function run()
  {
    // Fast path: callers that already know both ids skip the lookup.
    if ($this->profile_id && $this->player_id && $this->username) {
      return $this->renderLinks($this->profile_id, $this->player_id);
    }

    $params = [];
    $query = Profile::find()->joinWith('owner');
    if ($this->email) {
      $params['email'] = $this->email;
      $query->andFilterWhere(['player.email' => $this->email]);
    } elseif ($this->profile_id) {
      $params['profile_id'] = $this->profile_id;
      $query->andFilterWhere(['profile.id' => $this->profile_id]);
    } elseif ($this->player_id) {
      $params['player_id'] = $this->player_id;
      $query->andFilterWhere(['profile.player_id' => $this->player_id]);
    } elseif ($this->username) {
      $params['username'] = $this->username;
      $query->andFilterWhere(['player.username' => $this->username]);
    }

    if (empty($params)) {
      throw new \yii\base\InvalidConfigException('ProfileLink widget requires one of: email, profile_id, player_id, or username.');
    }
    if (($model = $query->one()) === null) {
      throw new \yii\base\InvalidConfigException('ProfileLink widget no player profile found.');
    }
    // Callers may provide only ids, fetch the username automatically from
    // the owner relation, which is available through the joined query above.
    if (empty($this->username)) {
      $this->username = $model->owner->username ?? null;
    }
    return $this->renderLinks($model->id, $model->player_id);
  }

  /**
   * Renders the profile link and, when requested, the action links.
   */
  protected function renderLinks($profile_id, $player_id)
  {
    $links[] = \yii\helpers\Html::a(
      $this->username,
      ['/frontend/profile/view-full', 'id' => $profile_id],
      ['target' => '_blank',]
    );
    $links[] = \yii\helpers\Html::a(
      '<i class="bi bi-trash"></i>',
      ['/frontend/player/delete', 'id' => $player_id],
      [
        'title' => 'Delete this user',
        'data-pjax' => '0',
        'data-method' => 'POST',
        'data' => ['confirm' => "Are you sure you want to delete this user?"]
      ]
    );

    if ($this->actions)
      return implode(" ", $links);
    return $links[0];
  }
}
