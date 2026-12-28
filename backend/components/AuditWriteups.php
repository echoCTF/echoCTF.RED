<?php

namespace app\components;

/**
 * Commands of a session that are also in a writeup of the target.
 *
 * A command matches a writeup line that holds it, with white space and IP addresses left out of both
 * (players have their own). A match is a reason to look, not a proof.
 */
class AuditWriteups
{
  const MIN_CHARS = 20;      // without white space; shorter commands say nothing
  const MATCHES_MAX = 100;
  const LINE_MAX = 300;      // what is kept of the writeup line

  // run by most players on most targets, whether or not a writeup has them
  const COMMON_RE = '~^(?:sudo\s+)?(?:'
    . '(?:python[23]?\s+-c|script\s).*(?:pty\.spawn|/dev/null)'
    . '|(?:export|stty|alias)\s'
    . '|find\s+/\S*\s.*-(?:perm|user|group|writable)\b'
    . '|(?:cat|less|head|tail|ls)(?:\s+-\w+)*\s+/(?:etc|home|root|tmp|var|proc|usr|opt)(?:/[\w.-]*){0,2}/?\s*(?:2>\s*/dev/null)?$'
    . '|(?:ssh|scp|ping|nmap|rustscan|apt|apt-get|pip3?)\s'
    . '|(?:bash|sh)\s+-i\s'
    . '|(?:nc|ncat|socat)\s'
    . ')~u';

  /**
   * @param array[] $commands the commands of a story
   * @param array[] $writeups ['id' => int, 'content' => string] each
   * @return array[] {t, src, command, writeup, line} each
   */
  public static function matches(array $commands, array $writeups)
  {
    $docs = [];
    foreach ($writeups as $w) {
      // a command wrapped with backslashes is one line
      $text = preg_replace('~\\\\\r?\n~', ' ', mb_scrub((string)$w['content'], 'UTF-8'));
      $lines = [];
      foreach (explode("\n", $text) as $line) {
        if (($n = self::norm($line)) !== '') {
          $lines[] = [$n, trim($line)];
        }
      }
      $docs[] = [$w['id'], implode("\n", array_column($lines, 0)), $lines];
    }
    $out = $seen = [];
    foreach ($commands as $c) {
      $command = mb_scrub((string)($c['text'] ?? ''), 'UTF-8');
      $key = self::norm($command);
      if (($c['chan'] ?? '') === 'restart' || isset($seen[$key]) || mb_strlen($key, 'UTF-8') < self::MIN_CHARS || preg_match(self::COMMON_RE, trim($command))) {
        continue;
      }
      $seen[$key] = true;
      foreach ($docs as list($id, $blob, $lines)) {
        if (strpos($blob, $key) === false) {
          continue;
        }
        foreach ($lines as list($n, $line)) {
          if (strpos($n, $key) !== false) {
            break;
          }
        }
        $out[] = ['t' => $c['t'] ?? null, 'src' => $c['src'] ?? null, 'command' => $command,
          'writeup' => (int)$id, 'line' => mb_substr($line, 0, self::LINE_MAX, 'UTF-8')];
        if (count($out) >= self::MATCHES_MAX) {
          return $out;
        }
      }
    }
    return $out;
  }

  private static function norm($text)
  {
    return preg_replace('~\s+~u', '', preg_replace('~(?<![\d.])(?:\d{1,3}\.){3}\d{1,3}(?![\d.])~u', 'IP', $text));
  }
}
