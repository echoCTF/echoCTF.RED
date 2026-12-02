<?php

use yii\db\Migration;

/**
 * asciinema-player 3.x instantiates WebAssembly, so the moderator CSP needs
 * 'wasm-unsafe-eval' in script-src for the audit session replay.
 */
class m261202_100200_csp_allow_wasm_for_audit_player extends Migration
{
  const TOKEN = "'wasm-unsafe-eval'";

  public function safeUp()
  {
    $csp = (new \yii\db\Query())->select('val')->from('sysconfig')->where(['id' => 'moderator_csp'])->scalar();
    if (!is_string($csp) || strpos($csp, self::TOKEN) !== false) {
      return;
    }
    $new = preg_replace("/(script-src\\s+'self')/", '$1 ' . self::TOKEN, $csp, 1, $count);
    if ($count !== 1) {
      throw new \yii\base\Exception("script-src 'self' not found in moderator_csp, add " . self::TOKEN . " to script-src on the configure page by hand.");
    }
    $this->update('sysconfig', ['val' => $new], ['id' => 'moderator_csp']);
  }

  public function safeDown()
  {
    $csp = (new \yii\db\Query())->select('val')->from('sysconfig')->where(['id' => 'moderator_csp'])->scalar();
    if (is_string($csp)) {
      $this->update('sysconfig', ['val' => str_replace(' ' . self::TOKEN, '', $csp)], ['id' => 'moderator_csp']);
    }
  }
}
