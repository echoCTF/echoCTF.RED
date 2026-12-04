<?php

use yii\db\Migration;

class m261204_112604_add_trigger_lookup_indexes extends Migration
{
  public function safeUp()
  {
    $this->createIndex(
      'idx_stream_model_modelid_player',
      '{{%stream}}',
      ['model', 'model_id', 'player_id']
    );

    $this->createIndex(
      'idx_team_stream_model_modelid',
      '{{%team_stream}}',
      ['model', 'model_id']
    );

    $this->createIndex(
      'idx_team_stream_streamid',
      '{{%team_stream}}',
      ['stream_id']
    );
  }

  public function safeDown()
  {
    $this->dropIndex(
      'idx_team_stream_streamid',
      '{{%team_stream}}'
    );

    $this->dropIndex(
      'idx_team_stream_model_modelid',
      '{{%team_stream}}'
    );

    $this->dropIndex(
      'idx_stream_model_modelid_player',
      '{{%stream}}'
    );
  }
}
