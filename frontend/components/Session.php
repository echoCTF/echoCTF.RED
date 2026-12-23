<?php

namespace app\components;

use Yii;

/**
 * Logs the PHP warnings that lead to a session failing to open.
 */
class Session extends \yii\web\Session
{
  public function open()
  {
    if ($this->getIsActive()) {
      return;
    }

    $warnings = [];
    $previous = null;
    // PHP calls user error handlers for @ suppressed errors too
    $previous = set_error_handler(function (...$error) use (&$warnings, &$previous) {
      $warnings[] = $error[1];
      // returning false keeps error_get_last() populated for Session::open()
      return $previous === null ? false : call_user_func_array($previous, $error);
    });

    try {
      parent::open();
    } finally {
      restore_error_handler();
      if ($warnings !== [] && !$this->getIsActive()) {
        Yii::error("Session open failed:\n" . implode("\n", $warnings), __METHOD__);
      }
    }
  }
}
