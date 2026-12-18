<?php

namespace app\modules\activity\models;

/**
 * This is the model class for table "archived_stream" implementing frontend methods.
 * Formatting is inherited from Stream, with fallbacks for records whose
 * related rows no longer exist.
 */
class ArchivedStream extends Stream
{

  public static function tableName()
  {
      return 'archived_stream';
  }

  /**
   * The table has no primary key, the rows keep the id they had in stream.
   */
  public static function primaryKey()
  {
      return ['id'];
  }

  public function getHeadshotMessage()
  {
    if (Headshot::findOne(['target_id' => $this->model_id, 'player_id' => $this->player_id]) === null)
      return $this->defaultMessage;
    return parent::getHeadshotMessage();
  }

  public function getChallengeMessage()
  {
    if (ChallengeSolver::findOne(['challenge_id' => $this->model_id, 'player_id' => $this->player_id]) === null)
      return $this->defaultMessage;
    return parent::getChallengeMessage();
  }
}
