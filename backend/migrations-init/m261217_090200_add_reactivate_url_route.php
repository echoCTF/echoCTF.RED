<?php

use yii\db\Migration;

class m261217_090200_add_reactivate_url_route extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
      $this->upsert('url_route', ['source' => 'reactivate', 'destination' => 'site/reactivate', 'weight' => 601], true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
      $this->delete('url_route', ['source' => 'reactivate']);
    }
}
