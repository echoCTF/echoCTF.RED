<?php

namespace app\components\validators;

use Yii;
use yii\validators\Validator;
use app\models\BannedPlayer;

/**
 * Fails when the username matches a pattern in the banned_player table.
 * Patterns use SQL LIKE, so bad% bans every username starting with bad.
 */
class BannedUsernameValidator extends Validator
{
  /**
   * {@inheritdoc}
   */
  public function init()
  {
    parent::init();
    if ($this->message === null) {
      $this->message = Yii::t('app', 'This username is banned.');
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function validateValue($value)
  {
    return BannedPlayer::isUsernameBanned((string) $value) ? [$this->message, []] : null;
  }
}
