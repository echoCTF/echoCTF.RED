<?php

namespace app\commands;

class MigrateVpnController extends MigrateController
{
  public $memcPort = 11211;

  public function options($actionID)
  {
    return array_merge(parent::options($actionID), ['memcPort']);
  }
}
