<?php

use yii\db\Migration;

class m261218_102630_update_countries extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->update('profile', ['country' => 'FR'], ['country' => 'FX']);
    $this->delete('country', ['id' => ['FX', 'TP', 'GK', 'XK', 'AN', 'CS']]);

    $this->insert('country', ['id' => 'AX', 'name' => 'Åland Islands']);
    $this->insert('country', ['id' => 'BL', 'name' => 'Saint Barthélemy']);
    $this->insert('country', ['id' => 'BQ', 'name' => 'Bonaire, Sint Eustatius and Saba']);
    $this->insert('country', ['id' => 'CW', 'name' => 'Curaçao']);
    $this->insert('country', ['id' => 'GG', 'name' => 'Guernsey']);
    $this->insert('country', ['id' => 'MF', 'name' => 'Saint Martin (French part)']);
    $this->insert('country', ['id' => 'SX', 'name' => 'Sint Maarten (Dutch part)']);

    $this->update('country', ['name' => 'Bolivia, Plurinational State of'], ['id' => 'BO']);
    $this->update('country', ['name' => 'Cabo Verde'], ['id' => 'CV']);
    $this->update('country', ['name' => 'Congo, The Democratic Republic of the'], ['id' => 'CD']);
    $this->update('country', ['name' => 'Côte d\'Ivoire'], ['id' => 'CI']);
    $this->update('country', ['name' => 'Czechia'], ['id' => 'CZ']);
    $this->update('country', ['name' => 'Heard Island and McDonald Islands'], ['id' => 'HM']);
    $this->update('country', ['name' => 'Libya'], ['id' => 'LY']);
    $this->update('country', ['name' => 'Palestine, State of'], ['id' => 'PS']);
    $this->update('country', ['name' => 'North Macedonia'], ['id' => 'MK']);
    $this->update('country', ['name' => 'Réunion'], ['id' => 'RE']);
    $this->update('country', ['name' => 'Saint Helena, Ascension and Tristan da Cunha'], ['id' => 'SH']);
    $this->update('country', ['name' => 'Eswatini'], ['id' => 'SZ']);
    $this->update('country', ['name' => 'Türkiye'], ['id' => 'TR']);
    $this->update('country', ['name' => 'Venezuela, Bolivarian Republic of'], ['id' => 'VE']);
    $this->update('country', ['name' => 'Virgin Islands, U.S.'], ['id' => 'VI']);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown() {}
}
