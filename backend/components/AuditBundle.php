<?php

namespace app\components;

use Yii;
use yii\db\Query;

/**
 * ctf-audit session bundles synced onto the moderator server.
 *
 * The console (cron) sees the bundles under audit_path, the web interface runs
 * chrooted and sees the same directory under audit_chroot_path. Only the console
 * runs the external tools; the web interface only reads files.
 *
 * Bundle files are exec.jsonl(.gz), io.jsonl(.gz), chain.log and meta.json.
 * Record timestamps are nanoseconds since the epoch.
 */
class AuditBundle
{
  const DEFAULT_PATH = '/home/moderatorUI/ctf-audit';
  const DEFAULT_CHROOT_PATH = '/ctf-audit';
  const DEFAULT_PYTHON = 'python3';
  /** @var string directory next to the bundles that holds the converted replay files */
  const CACHE_DIR = '.cache';
  const NS = 1000000000;
  /** @var string[] artifact kinds a moderator can replay in the browser: the
   * interactive ttys and the network streams. The remaining kinds (pipe,
   * misc) are only summarized as counts in the UI; their data stays in
   * timeline.txt and in the downloadable bundle. */
  const PLAYABLE_KINDS = ['pts', 'sock', 'unix', 'udp'];
  /** @var int[] pts indexes left out of the analysis and the replays: pts0 is the
   * container console (the entrypoint output), never a player's shell */
  const IGNORE_PTS = [0];
  /** @var string[] regular expressions for command lines that are not the player: the
   * analysis ignores a matching exec and everything it starts. This is the healthcheck the
   * platform installs; a target adds its own through its parameters json, see
   * targetIgnoreExec() */
  const IGNORE_EXEC = ['^(/bin/(ba)?sh )?(-c )?/usr/local/sbin/healthcheck\\.sh$'];

  /** @return string[] tool arguments for $option once per ignored pts */
  private static function ignorePtsArgs($option)
  {
    $args = [];
    foreach (self::IGNORE_PTS as $pts) {
      $args[] = $option;
      $args[] = (string)(int)$pts;
    }
    return $args;
  }

  /**
   * Command line patterns a target adds to IGNORE_EXEC through its parameters json, eg.
   * {"audit":{"ignore_exec":["^/usr/sbin/sshd .* -R$"]}}
   * Ignored when the session has no target or a pattern is not a valid regex.
   * @return string[]
   */
  private static function targetIgnoreExec($bundle)
  {
    $meta = self::meta(self::path() . '/' . $bundle);
    $id = $meta['target_id'] ?? null;
    if ($id === null || !ctype_digit((string)$id)) {
      return [];
    }
    $json = (new Query())->select('parameters')->from('target')->where(['id' => (int)$id])->scalar();
    $decoded = is_string($json) ? json_decode($json, true) : null;
    $list = is_array($decoded) ? ($decoded['audit']['ignore_exec'] ?? null) : null;
    if (!is_array($list)) {
      return [];
    }
    $patterns = [];
    foreach (array_slice($list, 0, 20) as $regex) {
      if (is_string($regex) && $regex !== '' && strlen($regex) <= 300
        && @preg_match('~' . str_replace('~', '\\~', $regex) . '~', '') !== false) {
        $patterns[] = $regex;
      }
    }
    return $patterns;
  }

  /**
   * IGNORE_EXEC patterns are ignored together with everything they start (--ignore-exec-tree);
   * a target's own patterns only for the matching command, what it starts is still analyzed
   * (--ignore-exec), so a player's shell started by a service is not lost.
   * @return string[] tool arguments
   */
  private static function ignoreExecArgs($bundle)
  {
    $args = [];
    foreach (self::IGNORE_EXEC as $regex) {
      $args[] = '--ignore-exec-tree';
      $args[] = $regex;
    }
    foreach (self::targetIgnoreExec($bundle) as $regex) {
      $args[] = '--ignore-exec';
      $args[] = $regex;
    }
    return $args;
  }

  private static function setting($key, $default)
  {
    $v = Yii::$app->sys->$key;
    if (!is_string($v) || trim($v) === '') {
      return $default;
    }
    $v = rtrim(trim($v), '/');
    return $v === '' ? '/' : $v;
  }

  /** @return string bundle directory as seen by the console */
  public static function path()
  {
    return self::setting('audit_path', self::DEFAULT_PATH);
  }

  /** @return string bundle directory as seen from inside the chroot */
  public static function chrootPath()
  {
    return self::setting('audit_chroot_path', self::DEFAULT_CHROOT_PATH);
  }

  /** @return string directory holding the audit tools, empty when not configured */
  public static function toolsPath()
  {
    return self::setting('audit_tools_path', '');
  }

  public static function python()
  {
    return self::setting('audit_python', self::DEFAULT_PYTHON);
  }

  public static function cacheDir($bundle)
  {
    return self::path() . '/' . self::CACHE_DIR . '/' . $bundle;
  }

  public static function chrootCacheDir($bundle)
  {
    return self::chrootPath() . '/' . self::CACHE_DIR . '/' . $bundle;
  }

  /**
   * Bundle directory names are single path components made of safe characters.
   */
  public static function validBundleName($name)
  {
    return is_string($name)
      && $name !== ''
      && strlen($name) <= 255
      && $name[0] !== '.'
      && preg_match('/^[A-Za-z0-9._-]+$/D', $name) === 1;
  }

  /**
   * File names the converter can produce for the replay.
   */
  public static function validArtifactName($name)
  {
    return is_string($name)
      && preg_match('/^(?:(?:pts|sock-|pipe-|unix-|udp-|misc-)\d+(?:\.io|-[A-Za-z0-9_-]+)?\.(?:cast|typescript|timing)|timeline\.txt)$/D', $name) === 1;
  }

  /**
   * Stream kind of a converter artifact name ('pts', 'sock', 'pipe', 'unix',
   * 'udp', 'misc'), null for anything else (e.g. timeline.txt).
   */
  public static function artifactKind($name)
  {
    if (!self::validArtifactName($name) || $name === 'timeline.txt') {
      return null;
    }
    return rtrim(substr($name, 0, strcspn($name, '0123456789')), '-');
  }

  /**
   * True when the artifact can be replayed in the browser.
   */
  public static function playableArtifact($name)
  {
    return in_array(self::artifactKind($name), self::PLAYABLE_KINDS, true);
  }

  /**
   * @return string[] bundle directory names under the console path
   */
  public static function bundles()
  {
    $out = [];
    $root = self::path();
    if (!is_dir($root)) {
      return $out;
    }
    foreach (scandir($root) as $n) {
      if (self::validBundleName($n) && is_dir($root . '/' . $n)) {
        $out[] = $n;
      }
    }
    sort($out);
    return $out;
  }

  /**
   * @return array|null parsed meta.json, null while the session is still being recorded
   */
  public static function meta($dir)
  {
    $f = rtrim($dir, '/') . '/meta.json';
    if (!is_file($f)) {
      return null;
    }
    $j = json_decode((string)file_get_contents($f), true);
    return is_array($j) ? $j : null;
  }

  /**
   * Yield decoded JSON objects from name or name.gz in the bundle directory.
   */
  public static function records($dir, $name)
  {
    $base = rtrim($dir, '/') . '/' . $name;
    if (is_file($base)) {
      $fh = fopen($base, 'rb');
      $read = function () use ($fh) {
        return fgets($fh);
      };
      $close = function () use ($fh) {
        fclose($fh);
      };
    } elseif (is_file($base . '.gz')) {
      $fh = gzopen($base . '.gz', 'rb');
      $read = function () use ($fh) {
        return gzgets($fh);
      };
      $close = function () use ($fh) {
        gzclose($fh);
      };
    } else {
      return;
    }
    if ($fh === false) {
      return;
    }
    try {
      while (($line = $read()) !== false) {
        $j = json_decode(trim($line), true);
        if (is_array($j)) {
          yield $j;
        }
      }
    } finally {
      $close();
    }
  }

  /**
   * @return array [first, last] record time as unix seconds, [null, null] without records
   */
  public static function timeRange($dir)
  {
    $min = null;
    $max = null;
    foreach (['exec.jsonl', 'io.jsonl'] as $n) {
      foreach (self::records($dir, $n) as $r) {
        if (!isset($r['t']) || !is_numeric($r['t'])) {
          continue;
        }
        $t = $r['t'] / self::NS;
        $min = $min === null ? $t : min($min, $t);
        $max = $max === null ? $t : max($max, $t);
      }
    }
    return [$min, $max];
  }

  /**
   * Exec records in time order with the gap in seconds since the previous one.
   * @return array of [offset, gap, uid, pid, comm, cmd]
   */
  public static function execList($dir)
  {
    $rows = [];
    foreach (self::records($dir, 'exec.jsonl') as $r) {
      if (!isset($r['t'])) {
        continue;
      }
      $rows[] = [
        't' => $r['t'] / self::NS,
        'uid' => $r['uid'] ?? null,
        'pid' => $r['pid'] ?? null,
        'comm' => $r['comm'] ?? '',
        'cmd' => implode(' ', array_map('strval', isset($r['argv']) && is_array($r['argv']) ? $r['argv'] : [])),
      ];
    }
    usort($rows, function ($a, $b) {
      return $a['t'] <=> $b['t'];
    });
    $first = $rows ? $rows[0]['t'] : 0;
    $prev = null;
    foreach ($rows as $i => $row) {
      $rows[$i]['offset'] = $row['t'] - $first;
      $rows[$i]['gap'] = $prev === null ? null : $row['t'] - $prev;
      $prev = $row['t'];
    }
    return $rows;
  }

  /**
   * Run a command without a shell.
   * @param string[] $argv
   * @return int exit code, -1 on timeout or when the command could not start
   */
  public static function run(array $argv, &$stdout, &$stderr, $timeout = 1800)
  {
    $stdout = '';
    $stderr = '';
    $proc = @proc_open($argv, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), ['PYTHONIOENCODING' => 'utf-8', 'PYTHONDONTWRITEBYTECODE' => '1']));
    if (!is_resource($proc)) {
      $stderr = 'failed to start ' . $argv[0];
      return -1;
    }
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $deadline = time() + $timeout;
    $open = [1 => $pipes[1], 2 => $pipes[2]];
    while ($open) {
      $r = array_values($open);
      $w = null;
      $e = null;
      if (stream_select($r, $w, $e, 1) === false) {
        break;
      }
      foreach ($r as $s) {
        $chunk = fread($s, 65536);
        $which = ($s === $pipes[1]) ? 1 : 2;
        if ($chunk === false || ($chunk === '' && feof($s))) {
          unset($open[$which]);
        } elseif ($which === 1) {
          $stdout .= $chunk;
        } else {
          $stderr .= $chunk;
        }
      }
      if (time() > $deadline) {
        proc_terminate($proc, 9);
        $stderr .= "\ntimed out after {$timeout}s";
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
        return -1;
      }
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    return proc_close($proc);
  }

  private static function tool($name)
  {
    return self::toolsPath() . '/' . $name;
  }

  /**
   * Run the analyzer on a bundle.
   * @return array|null the analyzer result for the bundle, null on failure (message in $error)
   */
  public static function analyze($bundle, &$error = null)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $rc = self::run(array_merge([self::python(), self::tool('analyze.py'), '--json'], self::ignorePtsArgs('--ignore-pts'), self::ignoreExecArgs($bundle), [self::path() . '/' . $bundle]), $out, $err);
    $j = json_decode($out, true);
    if ($rc !== 0 || !is_array($j) || !isset($j[0]['score'])) {
      $error = trim($err) !== '' ? trim($err) : 'analyze exited ' . $rc;
      return null;
    }
    return $j[0];
  }

  /**
   * Convert a bundle into replay files in its cache directory.
   * @return bool true on success, the tool output is returned in $output
   */
  public static function convert($bundle, &$output = null)
  {
    if (self::toolsPath() === '') {
      $output = 'audit_tools_path is not set';
      return false;
    }
    $dir = self::cacheDir($bundle);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
      $output = "cannot create $dir";
      return false;
    }
    $rc = self::run(array_merge([self::python(), self::tool('convert.py'), self::path() . '/' . $bundle, '-o', $dir, '--execve-markers', '--pure-output'], self::ignorePtsArgs('--skip-pts')), $out, $err);
    $output = trim($out . "\n" . $err);
    return $rc === 0;
  }
}
