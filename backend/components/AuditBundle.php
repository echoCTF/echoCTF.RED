<?php

namespace app\components;

use Yii;

/**
 * ctf-audit session bundles synced onto the moderator server.
 *
 * The console (cron) sees the bundles under audit_path, the web interface runs
 * chrooted and sees the same directory under audit_chroot_path. Only the console
 * runs the external tools; the web interface only reads files.
 *
 * Bundle files are exec.jsonl(.gz), io.jsonl(.gz), chain.log and meta.json.
 * The files of the cache directory are gzipped by the import: <name>.gz.
 * Record timestamps are nanoseconds since the epoch.
 */
class AuditBundle
{
  const DEFAULT_PATH = '/home/moderatorUI/ctf-audit';
  const DEFAULT_CHROOT_PATH = '/ctf-audit';
  const DEFAULT_PYTHON = 'python3';
  /** @var string directory next to the bundles that holds the converted replay files */
  const CACHE_DIR = '.cache';
  /** @var string directory next to the bundles that holds the archived bundles, see audit/archive */
  const ARCHIVE_DIR = '.archive';
  const NS = 1000000000;
  /** @var string[] artifact kinds a moderator can replay in the browser: the
   * interactive ttys and the network streams. The remaining kinds (pipe,
   * misc) are only summarized as counts in the UI; their data stays in
   * timeline.txt and in the downloadable bundle. tcp streams were named sock
   * before ctf-audit bundle version 3; sock stays for replay files converted
   * before that. */
  const PLAYABLE_KINDS = ['pts', 'tcp', 'sock', 'unix', 'udp'];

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
   * @return string|null the path of a file of a cache directory: name, or name.gz when there is no plain
   *   name, null when there is neither
   */
  public static function cacheFile($dir, $name)
  {
    foreach ([$name, $name . '.gz'] as $n) {
      if (is_file($dir . '/' . $n)) {
        return $dir . '/' . $n;
      }
    }
    return null;
  }

  /**
   * @return string|null the content of a file of a cache directory, unpacked, null when there is none
   */
  public static function cacheContent($dir, $name)
  {
    $f = self::cacheFile($dir, $name);
    $s = $f === null ? false : file_get_contents($f);
    if ($s !== false && substr($f, -3) === '.gz') {
      $s = gzdecode($s);
    }
    return $s === false ? null : $s;
  }

  /**
   * @return string[] the names of the files of a cache directory, without .gz
   */
  public static function cacheNames($dir)
  {
    $names = [];
    foreach (is_dir($dir) ? scandir($dir) : [] as $n) {
      if (is_file($dir . '/' . $n)) {
        $names[preg_replace('/\.gz$/D', '', $n)] = true;
      }
    }
    return array_keys($names);
  }

  /**
   * Gzip the files of a cache directory: each name becomes name.gz, replacing an older one, and the plain
   * file is removed.
   * @return int|false how many files were gzipped, false on an error (message in $error)
   */
  public static function gzipDir($dir, &$error = null)
  {
    $count = 0;
    foreach (is_dir($dir) ? scandir($dir) : [] as $n) {
      $file = $dir . '/' . $n;
      if (preg_match('/\.gz(\.tmp)?$/D', $n) || !is_file($file)) {
        continue;
      }
      // written aside and renamed, so a .gz is never half written
      $tmp = $file . '.gz.tmp';
      $in = fopen($file, 'rb');
      $out = gzopen($tmp, 'wb6');
      $ok = $in !== false && $out !== false;
      while ($ok && !feof($in)) {
        $chunk = fread($in, 1048576);
        $ok = $chunk !== false && ($chunk === '' || gzwrite($out, $chunk) !== false);
      }
      if ($in !== false) {
        fclose($in);
      }
      if ($out !== false) {
        $ok = gzclose($out) && $ok;
      }
      if (!$ok || !rename($tmp, $file . '.gz') || !unlink($file)) {
        @unlink($tmp);
        $error = "cannot gzip $file";
        return false;
      }
      $count++;
    }
    return $count;
  }

  /**
   * gzipDir() of the cache directory of a bundle, as seen by the console.
   * @return int|false
   */
  public static function gzipCache($bundle, &$error = null)
  {
    return self::gzipDir(self::cacheDir($bundle), $error);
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
      && preg_match('/^(?:(?:pts|tcp-|sock-|pipe-|unix-|udp-|misc-)\d+(?:\.io|-[A-Za-z0-9_-]+)?\.(?:cast|typescript|timing)|timeline\.txt)$/D', $name) === 1;
  }

  /**
   * Stream kind of a converter artifact name ('pts', 'tcp', 'sock', 'pipe', 'unix',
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
   * Number of replayable casts of a bundle, the ones the view lists under Replay.
   * @param bool $chroot true for the path seen by the web, false for the console path
   */
  public static function castCount($bundle, $chroot = true)
  {
    $cache = $chroot ? self::chrootCacheDir($bundle) : self::cacheDir($bundle);
    $count = 0;
    foreach (self::cacheNames($cache) as $n) {
      if (self::validArtifactName($n) && substr($n, -5) === '.cast' && self::playableArtifact($n)) {
        $count++;
      }
    }
    return $count;
  }

  /**
   * The directory of a bundle: in the bundles directory, else in the archive, else where a new one would be.
   * @param bool $chroot the path as seen by the moderator interface, else by the console
   */
  public static function bundleDir($bundle, $chroot = false)
  {
    $root = $chroot ? self::chrootPath() : self::path();
    foreach ([$root . '/' . $bundle, $root . '/' . self::ARCHIVE_DIR . '/' . $bundle] as $dir) {
      if (is_dir($dir)) {
        return $dir;
      }
    }
    return $root . '/' . $bundle;
  }

  /**
   * @return string[] bundle directory names under the console path
   */
  public static function bundles()
  {
    return self::bundlesIn(self::path());
  }

  /**
   * @return string[] bundle directory names in the archive, see audit/archive
   */
  public static function archivedBundles()
  {
    return self::bundlesIn(self::path() . '/' . self::ARCHIVE_DIR);
  }

  /**
   * @return string[] bundle directory names in a directory
   */
  private static function bundlesIn($root)
  {
    $out = [];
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
   * @param string[] $kinds only the lines with one of these, all when empty
   */
  public static function records($dir, $name, array $kinds = [])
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
        $has = !$kinds;
        foreach ($kinds as $kind) {
          $has = $has || strpos($line, '"' . $kind . '"') !== false;
        }
        if (!$has) {
          continue;
        }
        $j = json_decode(trim($line), true);
        if (is_array($j)) {
          yield $j;
        }
      }
    } finally {
      $close();
    }
  }

  /** @var int the most bytes of output lineOutput() reads */
  const OUTPUT_MAX = 1048576;
  /** what bash sends before its prompt */
  const PROMPT_MARK = "\x1b[?2004h";
  /** what bash sends when it takes a line */
  const TAKEN_MARK = "\x1b[?2004l";
  /** what zsh and fish draw before a prompt, to start it on a new line after an output without one */
  const NEW_PROMPT = '/(?:(?:\x1b\[[\d;]{0,12}m|\x1b\(B){0,4}(?:[#%]|\xe2\x8f\x8e)(?:\x1b\[[\d;]{0,12}m|\x1b\(B){0,4})?(?<! ) {10,}+\r(?:\xe2\x8f\x8e)? \r(?:\x1b\[K|(?=\r\x1b\[))/';
  /** a line that prints nothing, what is shown after it is only the prompt */
  const NO_OUTPUT = '/^\s*(?:cd|export)(?: [\w.\/~ =:"\'-]*)?$/D';
  /** how a prompt ends */
  const PROMPT_END = '/[#$%>\x{276f}\x{279c}\x{2717}\x{3bb}]\s*$/Du';
  /** channel of a line => the kinds of its input and of its output, tcp was named sock before bundle version 3 */
  const LINE_KINDS = [
    'tty' => [['tty_in'], ['tty_out']],
    'tcp_in' => [['tcp_in', 'sock_in'], ['tcp_out', 'sock_out']],
    'unix_in' => [['unix_in'], ['unix_out']],
    'udp_in' => [['udp_in'], ['udp_out']],
    'pipe_in' => [['pipe_in'], ['pipe_out']],
  ];

  /**
   * All the output of a line of the story or the summary, they keep only its first lines: what its stream
   * printed until the next line was entered on it. The prompt of the next line is left out when the shell
   * marks it or it is known from the other lines.
   * @param string $dir the bundle directory
   * @param string $chan the channel of the line
   * @param int $t the time of the line in ns, exact to a millisecond like the ones of $lines
   * @param string $first the first lines of its output, more than one line can have that time
   * @param int[] $lines the times of all the lines of the channel
   * @return string|null null when no line is certain: none of that time, or more and none with those first lines
   */
  public static function lineOutput($dir, $chan, $t, $first, array $lines)
  {
    if (!isset(self::LINE_KINDS[$chan])) {
      return null;
    }
    list($inKinds, $outKinds) = self::LINE_KINDS[$chan];
    // the streams where something was entered at that time, a web request is not a line
    $streams = [];
    foreach (self::records($dir, 'io.jsonl', $inKinds) as $r) {
      if (isset($r['t']) && abs($r['t'] - $t) <= 1000000 && in_array($r['kind'] ?? '', $inKinds, true)) {
        $data = base64_decode($r['data'] ?? '');
        if (strpbrk($data, "\r\n") !== false && !preg_match('#^[A-Z]+ \S+ HTTP/#', $data)) {
          $streams[$r['aux'] ?? 0] = ['before' => '', 'out' => [], 'size' => 0, 'line' => '', 'left' => '', 'lefts' => [], 'last' => null,
            'keys' => '', 'key' => 0, 'tgid' => null, 'entered' => [], 'input' => [], 'end' => null, 'tty' => $chan === 'tty'];
        }
      }
    }
    // what they printed, and what was entered on them until the first line after that time
    foreach ($streams ? self::records($dir, 'io.jsonl', array_merge($inKinds, $outKinds)) : [] as $r) {
      $aux = $r['aux'] ?? 0;
      if (!isset($r['t'], $streams[$aux]) || ($streams[$aux]['end'] !== null && $r['t'] > $streams[$aux]['end'])) {
        continue;
      }
      $s = &$streams[$aux];
      if (in_array($r['kind'] ?? '', $outKinds, true)) {
        $data = base64_decode($r['data'] ?? '');
        if ($s['tty']) {
          if (strncmp($data, "\r\x1b[", 3) === 0) {
            // the start of what NEW_PROMPT finds can be in the record before
            if ($s['out']) {
              $i = count($s['out']) - 1;
              $s['out'][$i]['data'] = self::markPrompts($s['out'][$i]['data'], "\r\x1b[");
            } else {
              $s['before'] = self::markPrompts($s['before'], "\r\x1b[");
            }
          }
          $data = self::markPrompts($data);
        }
        $s['line'] = substr(strrchr("\n" . $s['line'] . $data, "\n"), 1, 4096);
        if ($r['t'] < $t - 1000000) {
          $s['before'] = substr($s['before'] . $data, -16384);
        } elseif ($s['size'] <= self::OUTPUT_MAX) {
          $s['size'] += strlen($data);
          $s['out'][] = ['t' => $r['t'], 'data' => $data];
        }
      } elseif (in_array($r['kind'] ?? '', $inKinds, true)) {
        if ($s['tgid'] !== ($r['tgid'] ?? null)) {
          // another connection: the number of a closed terminal is used again
          $s['tgid'] = $r['tgid'] ?? null;
          $s['lefts'] = [];
          $s['last'] = null;
          $s['keys'] = '';
        }
        if ($s['keys'] === '') {
          // the first key of a line, what is shown on its left ends with the prompt. It can have the end
          // of an output before it
          $s['key'] = $r['t'];
          $s['left'] = $s['line'];
          if (strlen($s['left']) <= 1024 && (count($s['lefts']) < 500 || isset($s['lefts'][$s['left']]))) {
            $s['lefts'][$s['left']] = !empty($s['lefts'][$s['left']]) || $s['last'] === null || preg_match(self::NO_OUTPUT, $s['last']);
          }
        }
        if ($r['t'] >= $t - 1000000) {
          $s['input'][] = ['t' => $r['t'], 'tab' => strpos(base64_decode($r['data'] ?? ''), "\t") !== false];
        }
        $entered = explode("\n", $s['keys'] . str_replace(["\r\n", "\r"], "\n", base64_decode($r['data'] ?? '')));
        // what comes after the last Enter, more than this is not a line
        $s['keys'] = substr(array_pop($entered), -65536);
        // the last line that is not empty
        $entered = array_filter($entered, function ($e) {
          return trim($e) !== '';
        });
        $keys = (string)end($entered);
        $s['last'] = $keys === '' ? $s['last'] : substr($keys, 0, 200);
        if (trim($keys) !== '' && $r['t'] >= $t - 1000000 && self::isLine($r['t'], $lines)) {
          $s['entered'][] = ['t' => $r['t'], 'keys' => $keys, 'left' => $s['left'], 'lefts' => $s['lefts'], 'key' => $s['key']];
          $s['end'] = $r['t'] > $t + 1000000 ? $r['t'] : null;
        }
      }
      unset($s);
    }
    $texts = [];
    foreach ($streams as $s) {
      foreach ($s['entered'] as $i => $line) {
        if (abs($line['t'] - $t) <= 1000000) {
          list($text, $all) = self::outputBetween($s, $line, $s['entered'][$i + 1] ?? null);
          if (self::hasLines($all, $first)) {
            return $text;
          }
          $texts[] = $text;
        }
      }
    }
    // a binary file is not written the same way in both, one line at that time needs no first lines
    return count(array_unique($texts)) === 1 ? $texts[0] : null;
  }

  /**
   * @param int $t
   * @param int[] $lines
   * @return bool true when a line has that time, the times of the lines are exact to a millisecond
   */
  private static function isLine($t, array $lines)
  {
    foreach ($lines as $line) {
      if (abs($line - $t) <= 1000000) {
        return true;
      }
    }
    return false;
  }

  /**
   * @param array $stream a stream of lineOutput()
   * @param array $line the t and the keys of a line entered on it
   * @param array|null $next the same of the next line, null for the last one
   * @return string[] the output, and all that was printed: with the echo of the line and the next prompt
   */
  private static function outputBetween(array $stream, array $line, $next)
  {
    $before = $stream['before'];
    $out = [];
    $typing = 0;  // bytes printed since the first key of the next line
    $typed = [];  // bytes printed before each input until the next line
    foreach ($stream['out'] as $r) {
      if ($r['t'] <= $line['t']) {
        $before .= $r['data'];
      } elseif ($next === null || $r['t'] <= $next['t']) {
        $out[] = $r;
        $typing += $next !== null && $r['t'] >= $next['key'] ? strlen($r['data']) : 0;
      }
    }
    usort($out, function ($a, $b) {
      return $a['t'] <=> $b['t'];
    });
    $printed = $out;
    $out = implode('', array_column($out, 'data'));
    $cut = strlen($out) > self::OUTPUT_MAX;
    $out = substr($out, 0, self::OUTPUT_MAX);
    $tab = false;
    $i = $bytes = 0;
    foreach ($stream['input'] as $r) {
      if ($r['t'] > $line['t'] && ($next === null || $r['t'] < $next['t'])) {
        while ($i < count($printed) && $printed[$i]['t'] <= $r['t']) {
          $bytes += strlen($printed[$i++]['data']);
        }
        $typed[] = $bytes;
        $tab = $tab || $r['tab'];
      }
    }
    $all = self::plainText($out);
    $keys = self::plainText($line['keys']);
    // bash marks its prompt, and where it takes a line: what is before that is the drawing of the line
    $start = $stream['tty'] ? strpos($out, self::TAKEN_MARK) : false;
    $taken = $start !== false && strrpos("\n" . $before, self::PROMPT_MARK) > (int)strrpos("\n" . $before, self::TAKEN_MARK)
      && strpos(self::bare(self::plainText(substr($before, -16384))) . self::bare($keys), self::bare(self::plainText(substr($out, 0, $start)))) !== false;
    // a paste waits for Enter with its lines highlighted
    if (!$taken && $start !== false && preg_match('/\A(?:(?:[\r\n ]|\x1b\[\d*[CK])*\x1b\[7m[^\x1b]*\x1b\[27m)+/', $out, $m)) {
      $taken = strpos(self::bare(self::plainText($m[0])), self::bare($keys)) !== false;
    }
    if ($taken) {
      $start += strlen(self::TAKEN_MARK);
      $out = substr($out, $start);
      foreach ($typed as $i => $at) {
        $typed[$i] = $at - $start;
      }
    }
    if (!$taken && $stream['tty'] && self::isWideEcho((string)strstr($out, "\n", true), $keys)) {
      $out = strstr($out, "\n");
    }
    $ended = $stream['tty'] && strpos($out, self::PROMPT_MARK) !== false && strpos($out, "\x1b[?1049h") === false;
    if ($ended) {
      $out = self::withoutPrompts($out, $cut ? 0 : $typing, $typed, $tab, self::lastPrompt($before), $next);
    }
    $text = self::plainText($out);

    if (!$taken) {
      // a shell can draw a pasted text again after its Enter, it moves the cursor back first
      $shown = explode("\n", self::plainText(substr($before, -16384)));
      $redrawn = $stream['tty'] && preg_match('/\A(?:\x08|\r?\x1b\[\d*[ACD])/', $out) ? self::redrawn($shown, $text) : 0;
      $text = substr($text, $redrawn);
      // the last keys of the line can be echoed after it, a terminal without a type shows only the end of a long line
      $echo = $redrawn ? '' : (string)strstr($text, "\n", true);
      $short = $stream['tty'] && strlen($echo) > 8 && $echo[0] === '<';
      if ($short ? self::endsWith($keys, substr($echo, 1)) || self::endsWith($echo, $keys) : self::endsWith($keys, $echo)) {
        $rest = substr($keys, 0, strlen($keys) - strlen($echo));
        if ($short || $rest === '' || self::endsWith(end($shown), $rest)) {
          $text = substr($text, strlen($echo));
        }
      }
    }
    if (!$ended && $next !== null && !$cut) {
      $start = (int)strrpos("\n" . $text, "\n");
      $text = substr($text, 0, $start + self::promptAt(substr($text, $start), $next['left'], $next['lefts'], self::plainText($next['keys'])));
    }
    // without the empty lines around it, the first line keeps its indent
    $text = rtrim(substr($text, (int)strrpos("\n" . substr($text, 0, strspn($text, " \t\n")), "\n")));
    return [$cut ? $text . "\n[only the first " . (self::OUTPUT_MAX >> 20) . " MB is shown]" : $text, $all];
  }

  /**
   * @param string $data what a terminal printed
   * @param string $next the start of what it printed next, only an end that goes on with it is looked at
   * @return string the same with PROMPT_MARK in place of what zsh and fish draw before a prompt
   */
  private static function markPrompts($data, $next = '')
  {
    if ($next !== '' && substr($data, -3) !== "\r \r") {
      return $data;
    }
    $data = preg_replace(self::NEW_PROMPT, self::PROMPT_MARK . "\r", $data . $next);
    return substr($data, 0, strlen($data) - strlen($next));
  }

  /**
   * The output of a line without the prompts of bash and what is typed at them. What a program prints
   * between the same marks stays.
   * @param string $out from PROMPT_MARK on it is a prompt, until TAKEN_MARK
   * @param int $typing how many bytes at the end were printed since the first key of the next line
   * @param int[] $typed how many bytes were printed before each input
   * @param bool $tab true when a Tab was typed, the shell prints a list for it
   * @param string $prompt lastPrompt() of the line
   * @param array|null $next the next line, as for outputBetween()
   * @return string
   */
  private static function withoutPrompts($out, $typing, array $typed, $tab, $prompt, $next)
  {
    $parts = explode(self::PROMPT_MARK, $out);
    $text = array_shift($parts);
    $from = strlen($text);
    // the prompt of the next line, when that is certain
    $own = $next === null ? '' : self::plainText($next['left']);
    if ($own !== '' && self::promptAt($own, $next['left'], $next['lefts'], self::plainText($next['keys'])) !== 0) {
      $own = '';
    }
    $n = 0;
    foreach ($parts as $i => $part) {
      $taken = strpos($part, self::TAKEN_MARK);
      if ($taken !== false) {
        while ($n < count($typed) && $typed[$n] < $from) {
          $n++;
        }
        $at = substr($part, 0, $taken);
        // only an Enter, or Ctrl-C, also typed before the prompt was there
        $enter = substr_count($at, "\n") < 2 && (($n < count($typed) && $typed[$n] <= $from + strlen(self::PROMPT_MARK) + $taken)
          || (self::isPrompt($at) && in_array(trim(self::plainText($at), "\n"), ['', $own], true)));
        $text .= ($enter ? '' : $at) . substr($part, $taken + strlen(self::TAKEN_MARK));
      } elseif ($i === count($parts) - 1) {
        $at = substr($part, 0, max(0, strlen($part) - $typing));
        $lines = (int)strrpos("\n" . $at, "\n");
        $text .= substr($at, 0, $lines);
        if (!self::isPrompt(substr($at, $lines))) {
          $text .= substr($at, $lines);
        } elseif ($lines && $next !== null) {
          // a shell without marks can come after the mark of another one
          $end = self::plainText(substr($at, $lines));
          $text .= substr($end, 0, self::promptAt($end, $next['left'], $next['lefts'], self::plainText($next['keys'])));
        }
        // printed in the background while the next line was typed
        $last = substr($part, strlen($at));
        if (!$tab && strpos(preg_replace('/\x1b\[[\d;]*[mK]/', '', $last), "\x1b") === false) {
          $text .= substr($last, 0, (int)strrpos("\n" . $last, "\n"));
        }
      } elseif (strncmp($part, "\r", 1) !== 0) {
        $text .= $part;
      } elseif ($prompt === '' || trim(self::plainText($part)) !== $prompt) {
        // of zsh (NEW_PROMPT), the same prompt again is left out whole
        $lines = (int)strrpos("\n" . $part, "\n");
        $text .= substr($part, 0, $lines) . (self::isPrompt(substr($part, $lines)) ? '' : substr($part, $lines));
      }
      $from += strlen(self::PROMPT_MARK) + strlen($part);
    }
    return $text;
  }

  /**
   * @param string $before what a terminal printed before an Enter
   * @return string the prompt of the line when it is between two marks, as zsh draws it
   */
  private static function lastPrompt($before)
  {
    $parts = explode(self::PROMPT_MARK, substr($before, -16384));
    return count($parts) > 2 ? trim(self::plainText($parts[count($parts) - 2])) : '';
  }

  /**
   * @return bool true when the text ends like a prompt, or is empty
   */
  private static function isPrompt($text)
  {
    $text = self::plainText($text);
    return trim($text) === '' || preg_match(self::PROMPT_END, $text) === 1;
  }

  /**
   * @param string $line the first line printed after an Enter
   * @param string $keys the line that was entered
   * @return bool true when it is the echo of a line that is wider than the terminal: its last character is
   *   drawn again on the next row, or only the end of it is shown after a <, over what was there before
   */
  private static function isWideEcho($line, $keys)
  {
    $line = rtrim(strlen($line) > 65536 ? '' : $line, "\r");
    if (strpos($line, "\r") === false) {
      return false;
    }
    if (self::endsWith(trim(self::plainText($line)), $keys) || trim(self::plainText(preg_replace('/(.)\r\1/s', '$1', $line))) === trim($keys)) {
      return true;
    }
    $at = strrpos($line, "\r<");
    if ($at === false) {
      return false;
    }
    $shown = '';
    $pos = 0;
    foreach (str_split(substr($line, $at + 2)) as $ch) {
      if ($ch === "\x08") {
        $pos = max(0, $pos - 1);
      } elseif ($ch >= ' ') {
        $shown[$pos++] = $ch;
      }
    }
    return self::endsWith($keys, trim($shown)) || self::endsWith(trim($shown), $keys);
  }

  /**
   * @return bool true when the text ends with $end, that is not empty
   */
  private static function endsWith($text, $end)
  {
    return $end !== '' && substr($text, -strlen($end)) === $end;
  }

  /**
   * @param string[] $shown the last lines of the terminal before the Enter of a line
   * @param string $text what it printed after it
   * @return int how much of the start of the text is the end of what was shown, drawn again
   */
  private static function redrawn(array $shown, $text)
  {
    $shown = self::bare(implode('', $shown));
    $drawn = '';
    for ($end = 0; ($n = strpos($text, "\n", $end)) !== false && strlen($drawn) <= strlen($shown); $end = $n + 1) {
      $drawn .= self::bare(substr($text, $end, $n - $end));
      if ($drawn !== '' && substr($shown, -strlen($drawn)) === $drawn) {
        return $n;
      }
    }
    return 0;
  }

  /**
   * @param string $last the last line of an output
   * @param string $line what was printed on the line of the terminal before the first key of the next line: the
   *   prompt, after the end of the output when that has no new line
   * @param bool[] $lefts the same of the lines before and of the next line => true when it is only a prompt
   * @param string $keys the next line
   * @return int where the prompt starts in $last, its length when that is not certain
   */
  private static function promptAt($last, $line, array $lefts, $keys)
  {
    $prompts = [];
    foreach ($lefts as $shown => $only) {
      $shown = self::shownLine((string)$shown);
      $prompts[$shown] = $only || !empty($prompts[$shown]);
    }
    $left = self::shownLine($line);
    $line = self::plainText($line);
    if (!self::endsWith($line, $left) || strncmp($last, $line, strlen($line)) !== 0) {
      foreach (array_keys(array_filter($prompts)) as $prompt) {
        if (preg_match(self::PROMPT_END, $prompt) && strncmp($last, (string)$prompt, strlen($prompt)) === 0 && strpos($keys, substr($last, strlen($prompt))) === 0) {
          return 0;
        }
      }
      return strlen($last);
    }
    $start = strlen($line) - strlen($left);
    // a shell without a prompt of its own, or the next line of the same command
    if (preg_match('/^(?:((?:ba)?sh-\d\.\d+[#$] )\1*|[#$>] )$/D', $left)) {
      return $start;
    }
    // the shortest prompt of the other lines that it ends with, one of a user and host also in another directory
    $at = null;
    foreach ($prompts as $prompt => $only) {
      $prompt = (string)$prompt;
      // the same twice can be the same output without a new line twice
      if ($prompt === $left && !$only) {
        continue;
      }
      if (preg_match('/^\[?[^\s@]+@[\w.-]+[: ]/', $prompt, $m)) {
        $from = strrpos($left, $m[0]);
      } else {
        $from = preg_match(self::PROMPT_END, $prompt) && self::endsWith($left, $prompt) ? strlen($left) - strlen($prompt) : false;
        // "$ " is also the end of longer prompts
        $from = $from !== false && preg_match('/@\S+:\S*$/', substr($left, 0, $from)) ? false : $from;
      }
      if ($from !== false) {
        $at = max((int)$at, $from);
      }
    }
    return $at === null ? strlen($last) : $start + $at;
  }

  /**
   * @param string $line the output of a terminal since the last new line
   * @return string what the terminal shows of it up to the cursor, empty when there is more after the cursor
   */
  private static function shownLine($line)
  {
    if (strpbrk($line, "\r\x08\x1b") === false) {
      return self::plainText($line);
    }
    if (strlen($line) > 1024) {
      return '';
    }
    $line = mb_scrub(preg_replace('/\x1b\][^\x07\x1b]*+(?:\x07|\x1b\\\\)|\x1b\(B/', '', $line), 'UTF-8');
    preg_match_all('/\x1b\[([\d;?]*)([@-~])|\x1b.?|[^\x1b]/su', $line, $parts, PREG_SET_ORDER);
    $shown = [];
    $at = 0;
    foreach ($parts as $m) {
      $op = $m[2] ?? '';
      if ($m[0] === "\r") {
        $at = 0;
      } elseif ($m[0] === "\x08" || $op === 'D') {
        $at = max(0, $at - max(1, (int)($m[1] ?? 1)));
      } elseif ($op === 'C') {
        $at = min(1024, $at + max(1, (int)$m[1]));
      } elseif ($op === 'K' || $op === 'J') {
        if ((int)$m[1] === 0) {
          array_splice($shown, $at);
        }
      } elseif ($m[0][0] >= ' ' && $m[0] !== "\x7f") {
        while (count($shown) < $at) {
          $shown[] = ' ';
        }
        $shown[$at++] = $m[0];
      }
    }
    if (trim(implode('', array_slice($shown, $at))) !== '') {
      return '';
    }
    return implode('', array_slice(array_pad($shown, $at, ' '), 0, $at));
  }

  /**
   * @return string the text without its spaces
   */
  private static function bare($s)
  {
    return preg_replace('/\s+/', '', $s);
  }

  /**
   * @param string $first lines of the story or the summary, without their spaces around, a long one is cut
   * @return bool true when the text has the lines in that order
   */
  private static function hasLines($text, $first)
  {
    // only the printable ASCII is compared, bytes that are not text are not written the same way in both
    $lines = explode("\n", preg_replace('/[^\x21-\x7e\n]/', '', $text));
    $at = 0;
    foreach (explode("\n", preg_replace('/[^\x21-\x7e\n]/', '', $first)) as $want) {
      while ($at < count($lines) && strncmp($lines[$at], $want, strlen($want)) !== 0) {
        $at++;
      }
      if ($at++ >= count($lines)) {
        return false;
      }
    }
    return true;
  }

  /**
   * @return string terminal output as text: no escape sequences and no control characters
   */
  private static function plainText($s)
  {
    $s = preg_replace('/\x1b(?:\[[0-?]*[ -\/]*[@-~]|\][^\x07\x1b]*+(?:\x07|\x1b\\\\)|[()][A-Za-z0-9]|O.|[^\n])/', '', $s);
    return preg_replace('/[\x00-\x08\x0b-\x1f\x7f]/', '', mb_scrub($s, 'UTF-8'));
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
   * @return array of [offset, gap, uid, pid, exe, cmd]
   */
  /**
   * Events of the timeline.jsonl that convert.py writes next to timeline.txt.
   * @param string $file path of timeline.jsonl
   * @return array|null rows with n (position), t (seconds from the start), kind, stream, bytes, text,
   *   null when the file does not exist (the bundle was converted before the file was added)
   */
  public static function timelineList($file)
  {
    // plain or gzipped, gzopen() reads both
    $file = self::cacheFile(dirname($file), basename($file));
    if ($file === null || ($fh = gzopen($file, 'rb')) === false) {
      return null;
    }
    $rows = [];
    while (($line = gzgets($fh)) !== false) {
      $j = json_decode(trim($line), true);
      if (!is_array($j) || !isset($j['t'])) {
        continue;
      }
      $rows[] = [
        'n' => count($rows) + 1,
        't' => (float)$j['t'],
        'kind' => (string)($j['kind'] ?? ''),
        'stream' => (string)($j['stream'] ?? ''),
        'bytes' => $j['bytes'] ?? null,
        'uid' => $j['uid'] ?? null,
        // tcp and udp: the peer address (bundle_version 3)
        'peer' => (string)($j['peer'] ?? ''),
        'text' => (string)($j['text'] ?? ''),
      ];
    }
    gzclose($fh);
    return $rows;
  }

  /** Same rule as healthcheck_execs() in ctf-audit tools/analyze.py */
  const HEALTHCHECK_RE = '#^(?:/bin/(?:ba)?sh (?:-c )?)?/usr/local/sbin/healthcheck\.sh$#';
  const RUNC_INIT_CMD = 'runc init';
  /** the pipeline of the healthcheck that checks the flag, in the order of its stages */
  const HEALTHCHECK_PIPELINE = ['env', 'grep ETSCTF_FLAG', 'sha256sum', 'awk {print $1}'];
  /** how the healthcheck tests that a port is open, the listener starts its service for it */
  const HEALTHCHECK_PORT_CMD = 'nc -z ';
  /** @var float seconds: a service the healthcheck starts, starts this close after the test of its port. EXEC_BURST_S of analyze.py */
  const HEALTHCHECK_SERVICE_GAP = 0.5;
  /** the io kinds of the input of a connection or of a terminal, sock_in before bundle version 3 */
  const CONNECTION_IN = ['tcp_in', 'udp_in', 'tty_in', 'sock_in'];

  /**
   * The execs of the container healthchecks, grouped in runs:
   * 1. every healthcheck.sh run and every exec below one of those: its ppid, or in bundles with a
   *    parents chain (bundle_version 3) any of its ancestors, is the pid of one of those. Exact links
   *    only. Mirrors healthcheck_execs() of ctf-audit tools/analyze.py.
   * 2. the `runc init` that is directly followed (in time order) by the healthcheck.sh run. No pid links
   *    them. A `runc init` followed by anything else is not part of a run.
   * 3. the stages of the flag pipeline, `env | grep ETSCTF_FLAG | sha256sum | awk '{print $1}'`. They run
   *    in a subshell whose exec was not recorded, so their ppid is a pid that is not in the data. With a
   *    parents chain they are linked by 1. Without it, the
   *    four execs that share such a ppid and are exactly those four commands are one pipeline. It belongs
   *    to the last run that started before it, when its ppid is above the pid of that run and below the
   *    pid of the next run.
   * 4. the services that the port tests of the run start, with everything below them (healthcheckServices()).
   * @param array $rows rows of execList() sorted by t, with pid, tgid, ppid, ancestors and cmd
   * @param array $input tgid => 'connection' for the processes that got input from a connection or a terminal,
   *   'unix' for the others that got input from a unix socket
   * @return array row index => ['run' => row index of the first healthcheck.sh of the run,
   *   'pipe' => ppid of the pipeline or null, 'root' => true for that first healthcheck.sh]
   */
  public static function healthcheckRows($rows, $input)
  {
    $marked = [];
    $hits = [];
    foreach ($rows as $i => $r) {
      if ($r['cmd'] === self::RUNC_INIT_CMD) {
        continue;
      }
      $up = null;
      foreach ($r['ancestors'] ?? ($r['ppid'] === null ? [] : [$r['ppid']]) as $a) {
        if (isset($marked[$a])) {
          $up = $a;
          break;
        }
      }
      if ($up !== null) {
        // a child, also a healthcheck.sh run started by the sh -c wrapper of the same healthcheck
        $marked[$r['tgid']] = $marked[$up];
        $hits[$i] = ['run' => $marked[$up], 'pipe' => null, 'root' => false];
      } elseif (preg_match(self::HEALTHCHECK_RE, $r['cmd']) === 1) {
        $marked[$r['tgid']] = $i;
        $hits[$i] = ['run' => $i, 'pipe' => null, 'root' => true];
      }
    }
    foreach ($rows as $i => $r) {
      if ($r['cmd'] === self::RUNC_INIT_CMD && isset($hits[$i + 1]) && $hits[$i + 1]['root']) {
        $hits[$i] = ['run' => $i + 1, 'pipe' => null, 'root' => false];
      }
    }

    $start = [];
    foreach ($hits as $i => $h) {
      $start[$h['run']] = min($start[$h['run']] ?? $i, $i);
    }
    $runs = array_keys($start);
    sort($runs);
    $seen = [];
    foreach ($rows as $r) {
      $seen[$r['tgid']] = true;
    }
    $groups = [];
    foreach ($rows as $i => $r) {
      if (!isset($hits[$i]) && $r['ppid'] !== null && !isset($seen[$r['ppid']])) {
        $groups[$r['ppid']][] = $i;
      }
    }
    $expected = self::HEALTHCHECK_PIPELINE;
    sort($expected);
    foreach ($groups as $ppid => $idx) {
      $cmds = array_map(function ($i) use ($rows) { return $rows[$i]['cmd']; }, $idx);
      sort($cmds);
      if ($cmds !== $expected) {
        continue;
      }
      $first = min($idx);
      $run = null;
      $next = null;
      foreach ($runs as $r) {
        if ($start[$r] < $first) {
          $run = $r;
        } else {
          $next = $r;
          break;
        }
      }
      if ($run === null || $rows[$run]['pid'] >= $ppid || ($next !== null && $ppid >= $rows[$next]['pid'])) {
        continue;
      }
      foreach ($idx as $i) {
        $hits[$i] = ['run' => $run, 'pipe' => $ppid, 'root' => false];
      }
    }
    foreach (self::healthcheckServices($rows, $hits, $input) as $i => $run) {
      $hits[$i] = ['run' => $run, 'pipe' => null, 'root' => false];
    }
    return $hits;
  }

  /**
   * The services the healthcheck starts by testing their ports, with everything below them. The listener
   * (e.g. socat) forks for the connection and the fork starts the service, so no pid links it to the
   * healthcheck. A service is an exec
   * 1. whose parent has no exec record and a pid above the one of an `nc -z` of the run
   * 2. that starts at most HEALTHCHECK_SERVICE_GAP after that nc
   * 3. whose connection got no input: not the service, not the processes above it and not the ones
   *    below it, the forks without an exec record included when the data links them
   * 4. whose command line is started like this after two or more runs, not once by a player at that moment
   * Mirrors healthcheck_services() of ctf-audit tools/analyze.py.
   * @param array $rows as for healthcheckRows()
   * @param array $hits row index => ['run' => ...], the rows linked to a run
   * @param array $input as for healthcheckRows()
   * @return array row index => row index of the first healthcheck.sh of the run
   */
  private static function healthcheckServices($rows, $hits, $input)
  {
    $seen = [];
    foreach ($rows as $r) {
      $seen[$r['tgid']] = true;
    }
    $ports = [];
    $below = [];
    $members = [];
    $runOf = [];
    $silent = [];
    foreach ($rows as $i => $r) {
      if ($r['cmd'] === self::RUNC_INIT_CMD) {
        continue;
      }
      if (isset($hits[$i])) {
        if (strpos($r['cmd'], self::HEALTHCHECK_PORT_CMD) === 0) {
          $ports[] = $i;
        }
        continue;
      }
      $s = null;
      foreach ($r['ancestors'] as $a) {
        if (isset($below[$a])) {
          $s = $below[$a];
          break;
        }
      }
      if ($s === null) {
        if ($r['ppid'] === null || isset($seen[$r['ppid']])) {
          continue;
        }
        $port = null;
        for ($n = count($ports) - 1; $n >= 0 && $r['t'] - $rows[$ports[$n]]['t'] <= self::HEALTHCHECK_SERVICE_GAP; $n--) {
          if ($rows[$ports[$n]]['pid'] < $r['ppid']) {
            $port = $ports[$n];
            break;
          }
        }
        if ($port === null) {
          continue;
        }
        $s = $i;
        $runOf[$s] = $hits[$port]['run'];
        $silent[$s] = true;
        $below[$r['ppid']] = $s;
      }
      $below[$r['tgid']] = $s;
      $members[$s][] = $i;
      if (($input[$r['tgid']] ?? '') === 'connection') {
        $silent[$s] = false;
      }
      $forks = true;
      foreach ($r['ancestors'] as $a) {
        $forks = $forks && !isset($seen[$a]);
        // a web server hands a request to a fork over a unix socket (php-fpm)
        if (isset($input[$a]) && ($input[$a] === 'connection' || $forks)) {
          $silent[$s] = false;
        }
      }
    }
    $runs = [];
    foreach ($runOf as $s => $run) {
      if ($silent[$s]) {
        $runs[$rows[$s]['cmd']][$run] = true;
      }
    }
    $out = [];
    foreach ($members as $s => $idx) {
      if ($silent[$s] && count($runs[$rows[$s]['cmd']]) > 1) {
        foreach ($idx as $i) {
          $out[$i] = $runOf[$s];
        }
      }
    }
    return $out;
  }

  /** @var float seconds: execs of one parent that start this close to each other are guessed to be one pipeline */
  const PIPELINE_GUESS_GAP = 0.005;

  /**
   * The execs that are the stages of one pipeline.
   * 1. When the bundle has pipe data (an exec with `in` or `out`, written by the sensor), the pipelines are exact:
   *    the stages of one parent where the pipe on the stdout of one is the pipe on the stdin of another.
   * 2. A bundle without any pipe data has no way to tell, so execs of one parent that each start within
   *    PIPELINE_GUESS_GAP of the previous one are guessed to be a pipeline.
   * The execs in $skip (the healthcheck) are left out.
   * @param array $rows rows of execList() sorted by t, with ppid, t, in and out
   * @param array $skip row index => anything, the rows to leave out
   * @return array row index => ['chain' => row index of the first stage, 'exact' => bool, 'stage' => position]
   */
  public static function pipelineRows($rows, $skip = [])
  {
    $exact = false;
    foreach ($rows as $r) {
      if ($r['in'] !== null || $r['out'] !== null) {
        $exact = true;
        break;
      }
    }
    return $exact ? self::exactPipelines($rows, $skip) : self::guessedPipelines($rows, $skip);
  }

  private static function exactPipelines($rows, $skip)
  {
    $writers = [];
    foreach ($rows as $i => $r) {
      if (!isset($skip[$i]) && $r['out'] !== null && $r['ppid'] !== null) {
        $writers[$r['out']][] = $i;
      }
    }
    $next = [];
    $prev = [];
    $parent = [];
    $find = function ($i) use (&$parent, &$find) {
      return ($parent[$i] ?? $i) === $i ? $i : ($parent[$i] = $find($parent[$i]));
    };
    foreach ($rows as $j => $r) {
      if (isset($skip[$j]) || $r['in'] === null || $r['ppid'] === null) {
        continue;
      }
      foreach ($writers[$r['in']] ?? [] as $i) {
        if ($i !== $j && $rows[$i]['ppid'] === $r['ppid']) {
          $next[$i][] = $j;
          $prev[$j][] = $i;
          $parent[$find($i)] = $find($j);
        }
      }
    }
    $members = [];
    foreach (array_keys($next + $prev) as $i) {
      $members[$find($i)][] = $i;
    }
    $out = [];
    foreach ($members as $idx) {
      sort($idx);
      // the order of the pipeline: a stage comes after the stages that feed it, ties in order of time
      $done = [];
      $order = [];
      while (count($order) < count($idx)) {
        $added = false;
        foreach ($idx as $i) {
          if (isset($done[$i])) {
            continue;
          }
          $ready = true;
          foreach ($prev[$i] ?? [] as $p) {
            if (!isset($done[$p])) {
              $ready = false;
            }
          }
          if ($ready) {
            $done[$i] = true;
            $order[] = $i;
            $added = true;
            break;
          }
        }
        if (!$added) {
          // a loop of pipes, keep the order of time
          foreach ($idx as $i) {
            if (!isset($done[$i])) {
              $done[$i] = true;
              $order[] = $i;
            }
          }
        }
      }
      foreach ($order as $pos => $i) {
        $out[$i] = ['chain' => $idx[0], 'exact' => true, 'stage' => $pos];
      }
    }
    return $out;
  }

  private static function guessedPipelines($rows, $skip)
  {
    $last = [];
    $start = [];
    $members = [];
    foreach ($rows as $i => $r) {
      if (isset($skip[$i]) || $r['ppid'] === null) {
        continue;
      }
      $p = $r['ppid'];
      if (isset($last[$p]) && $r['t'] - $rows[$last[$p]]['t'] <= self::PIPELINE_GUESS_GAP) {
        $members[$start[$p]][] = $i;
      } else {
        $start[$p] = $i;
        $members[$i] = [$i];
      }
      $last[$p] = $i;
    }
    $out = [];
    foreach ($members as $idx) {
      if (count($idx) < 2) {
        continue;
      }
      foreach ($idx as $pos => $i) {
        $out[$i] = ['chain' => $idx[0], 'exact' => false, 'stage' => $pos];
      }
    }
    return $out;
  }

  /**
   * The tgids above an exec record, nearest first: its ppid, then the rest of its parents chain.
   * Mirrors ancestors() of ctf-audit tools/analyze.py.
   * @param array $r a line of exec.jsonl
   * @return int[]
   */
  public static function ancestors($r)
  {
    $out = isset($r['ppid']) ? [(int)$r['ppid']] : [];
    foreach (isset($r['parents']) && is_array($r['parents']) ? $r['parents'] : [] as $p) {
      if (isset($p['tgid']) && !in_array((int)$p['tgid'], $out, true)) {
        $out[] = (int)$p['tgid'];
      }
    }
    return $out;
  }

  /**
   * The options of a time in a list: its full date and time on hover, none when its start is not known.
   * @param int|null $start the ns the time counts from
   * @param float $seconds from that start
   */
  public static function utcTitle($start, $seconds = 0)
  {
    return $start ? ['title' => gmdate('Y-m-d H:i:s', intdiv((int)$start + (int)round((float)$seconds * self::NS), self::NS)) . ' UTC'] : [];
  }

  /**
   * @param string $dir of a bundle
   * @param array[] $scripts the rows of each run of a script, features.exec.script_rows of the analyzer:
   *   [script, [first row, last row, first row, ...]]
   */
  public static function execList($dir, array $scripts = [])
  {
    // pts numbers a process did tty I/O on, from the io records (aux of tty_in and tty_out)
    $pts = [];
    // the processes that got input from a connection, a terminal or a unix socket
    $input = [];
    foreach (self::records($dir, 'io.jsonl') as $r) {
      if (in_array($r['kind'] ?? '', self::CONNECTION_IN, true)) {
        $input[$r['tgid'] ?? $r['pid'] ?? 0] = 'connection';
      } elseif (($r['kind'] ?? '') === 'unix_in') {
        $input[$r['tgid'] ?? $r['pid'] ?? 0] = $input[$r['tgid'] ?? $r['pid'] ?? 0] ?? 'unix';
      }
      if (($r['kind'] ?? '') === 'tty_in' || ($r['kind'] ?? '') === 'tty_out') {
        $pts[$r['tgid'] ?? $r['pid'] ?? 0][(int)($r['aux'] ?? 0)] = true;
      }
    }
    $rows = [];
    foreach (self::records($dir, 'exec.jsonl') as $r) {
      if (!isset($r['t'])) {
        continue;
      }
      $own = $pts[$r['tgid'] ?? $r['pid'] ?? 0] ?? [];
      ksort($own);
      $rows[] = [
        't' => $r['t'] / self::NS,
        // the exact time, the rows of the analyzer count in its order
        'ns' => $r['t'],
        'uid' => $r['uid'] ?? null,
        'pid' => $r['pid'] ?? null,
        'tgid' => $r['tgid'] ?? $r['pid'] ?? null,
        'ppid' => $r['ppid'] ?? null,
        // the ppid, then the rest of the parents chain (bundle_version 3): the ancestors inside the
        // container, forked subshells included
        'ancestors' => self::ancestors($r),
        // the parents chain as text, comm(tgid) nearest first, '' when the bundle has none
        'parents' => implode(' < ', array_map(function ($p) {
          return (string)($p['comm'] ?? '') . '(' . (int)($p['tgid'] ?? 0) . ')';
        }, isset($r['parents']) && is_array($r['parents']) ? $r['parents'] : [])),
        // inode of the pipe on stdin and stdout, written by the sensor when that fd is a pipe
        'in' => isset($r['in']) ? (int)$r['in'] : null,
        'out' => isset($r['out']) ? (int)$r['out'] : null,
        'pts' => implode(',', array_keys($own)),
        'exe' => $r['exe'] ?? '',
        'cmd' => implode(' ', array_map('strval', isset($r['argv']) && is_array($r['argv']) ? $r['argv'] : [])),
      ];
    }
    usort($rows, function ($a, $b) {
      return $a['ns'] <=> $b['ns'];
    });
    $first = $rows ? $rows[0]['t'] : 0;
    $prev = null;
    $healthcheck = self::healthcheckRows($rows, $input);
    $script = [];
    foreach ($scripts as list($name, $places)) {
      foreach (array_chunk($places, 2) as list($from, $to)) {
        for ($i = $from; $i <= $to && isset($rows[$i]); $i++) {
          $script[$i] = ['run' => $places[0], 'name' => $name];
        }
      }
    }
    $pipelines = self::pipelineRows($rows, $healthcheck + $script);
    foreach ($rows as $i => $row) {
      $rows[$i]['chain'] = $pipelines[$i]['chain'] ?? null;
      $rows[$i]['exact'] = $pipelines[$i]['exact'] ?? false;
      $rows[$i]['stage'] = $pipelines[$i]['stage'] ?? 0;
      $rows[$i]['group'] = isset($healthcheck[$i]) ? 'HEALTHCHECK' : (isset($script[$i]) ? 'SCRIPT' : '');
      $rows[$i]['run'] = $healthcheck[$i]['run'] ?? $script[$i]['run'] ?? null;
      $rows[$i]['script'] = $script[$i]['name'] ?? null;
      $rows[$i]['pipe'] = $healthcheck[$i]['pipe'] ?? null;
      $rows[$i]['root'] = $healthcheck[$i]['root'] ?? false;
      $rows[$i]['start'] = $rows[0]['ns'];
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
    $proc = @proc_open($argv, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), ['PYTHONIOENCODING' => 'utf-8', 'PYTHONDONTWRITEBYTECODE' => '1', 'CTF_AUDIT_EXIT_WITH_PARENT' => '1']));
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
   * @param array[] $ignore the ignore list of the target, ['command' => string, 'tree' => bool, 'regex' => bool, 'exe' => string, 'uid' => int|null] each
   * @return array|null the analyzer result for the bundle, null on failure (message in $error)
   */
  public static function analyze($bundle, &$error = null, array $ignore = [], $startMs = 0)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $rc = self::runWithIgnore([self::python(), self::tool('analyze.py'), '--json'], $ignore, $startMs, [self::bundleDir($bundle)], $out, $err);
    $j = json_decode($out, true);
    if ($rc !== 0 || !is_array($j) || !isset($j[0]['score'])) {
      $error = trim($err) !== '' ? trim($err) : 'analyze exited ' . $rc;
      return null;
    }
    return $j[0];
  }

  /**
   * compare.py over the bundles of many players and targets.
   * @param array[] $sessions one per bundle: ['bundle' => string, 'player' => int, 'target' => int, 'ignore' => array[], 'start_ms' => int],
   *   ignore as for analyze()
   * @return array|null the matches, null on failure (message in $error)
   */
  public static function compare(array $sessions, &$error = null)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $rows = [];
    foreach ($sessions as $s) {
      $dir = self::bundleDir($s['bundle']);
      if (is_dir($dir)) {
        $rows[] = ['dir' => $dir, 'ignore' => array_map([self::class, 'ignoreRule'], $s['ignore'])] + $s;
      }
    }
    // without one bundle directory nothing can be compared, and every unreviewed match would be removed
    if ($sessions && !$rows) {
      $error = 'no bundle directory found under ' . self::path();
      return null;
    }
    $file = tempnam(sys_get_temp_dir(), 'audit-compare-');
    if ($file === false || file_put_contents($file, json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false) {
      $error = 'cannot write the input file';
      return null;
    }
    try {
      chmod($file, 0600);
      $rc = self::run([self::python(), self::tool('compare.py'), '--json', '--input', $file], $out, $err, 3600);
    } finally {
      @unlink($file);
    }
    $j = json_decode($out, true);
    if ($rc !== 0 || !isset($j['matches']) || !is_array($j['matches'])) {
      $error = trim($err) !== '' ? trim($err) : 'compare exited ' . $rc;
      return null;
    }
    return $j['matches'];
  }

  /**
   * Score stored features again with the points of now, without the bundles.
   * @param string[] $features id => the JSON of the features of a session or a pair
   * @return array[]|null id => ['score', 'verdict', 'evidence', 'features' => what goes with the evidence lines], or
   *   null for features the analyzer cannot score again; null on failure (message in $error)
   */
  public static function rescore(array $features, &$error = null)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $rows = [];
    foreach ($features as $id => $json) {
      $rows[] = '{"id":' . (int)$id . ',"features":' . $json . '}';
    }
    $file = tempnam(sys_get_temp_dir(), 'audit-rescore-');
    if ($file === false || file_put_contents($file, '[' . implode(',', $rows) . ']') === false) {
      $error = 'cannot write the input file';
      return null;
    }
    try {
      chmod($file, 0600);
      $rc = self::run([self::python(), self::tool('analyze.py'), '--rescore', $file], $out, $err);
    } finally {
      @unlink($file);
    }
    $j = json_decode($out, true);
    if ($rc !== 0 || !is_array($j)) {
      $error = trim($err) !== '' ? trim($err) : 'analyze exited ' . $rc;
      return null;
    }
    return array_column($j, 'result', 'id');
  }

  /**
   * @param array $entry an entry of the ignore list of a target
   * @return array the entry as the ctf-audit tools read it
   */
  private static function ignoreRule(array $entry)
  {
    $rule = ['command' => $entry['command'], 'regex' => !empty($entry['regex']), 'tree' => !empty($entry['tree'])];
    if (($entry['exe'] ?? '') !== '') {
      $rule['exe'] = $entry['exe'];
    }
    if (($entry['uid'] ?? null) !== null) {
      $rule['uid'] = (int)$entry['uid'];
    }
    return $rule;
  }

  /**
   * The ignore list goes in a file of its own, a JSON array for --ignore-file. A list of many targets
   * and entries does not fit on a command line (ARG_MAX), and the file has no such limit.
   * @param array[] $ignore the ignore list of the target, ['command' => string, 'tree' => bool, 'regex' => bool, 'exe' => string, 'uid' => int|null] each
   * @return string|false|null the path of the file, the caller removes it; null for an empty list, false when it cannot be written
   */
  private static function ignoreFile(array $ignore)
  {
    if (!$ignore) {
      return null;
    }
    $rules = array_map([self::class, 'ignoreRule'], $ignore);
    $file = tempnam(sys_get_temp_dir(), 'audit-ignore-');
    if ($file === false || file_put_contents($file, json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false) {
      return false;
    }
    chmod($file, 0600);
    return $file;
  }

  /**
   * The ignore options of analyze.py, story.py and summary.py.
   * @param array[] $ignore the ignore list of the target, ['command' => string, 'tree' => bool, 'regex' => bool, 'exe' => string, 'uid' => int|null] each
   * @return string[]
   */
  private static function ignoreArgs(array $ignore, $startMs)
  {
    $argv = [];
    foreach ($ignore as $entry) {
      if (($entry['exe'] ?? '') !== '' || ($entry['uid'] ?? null) !== null) {
        // an entry that needs the exe or the uid of the exec goes as a JSON object
        $rule = ['command' => $entry['command'], 'regex' => !empty($entry['regex']), 'tree' => !empty($entry['tree'])];
        if ($entry['exe'] !== '') {
          $rule['exe'] = $entry['exe'];
        }
        if ($entry['uid'] !== null) {
          $rule['uid'] = (int)$entry['uid'];
        }
        $argv[] = '--ignore-rule=' . json_encode($rule, JSON_UNESCAPED_SLASHES);
        continue;
      }
      // the = form, so a command line starting with a dash is not taken for an option
      $flag = !empty($entry['tree']) ? '--ignore-exec-tree' : '--ignore-exec';
      $argv[] = $flag . (!empty($entry['regex']) ? '-regex' : '') . '=' . $entry['command'];
    }
    if ((int)$startMs > 0) {
      $argv[] = '--ignore-start-ms=' . (int)$startMs;
    }
    return $argv;
  }

  /**
   * Run a ctf-audit tool with the ignore list of the target and its ignore start.
   * @param string[] $head the command and the options before the ignore options
   * @param string[] $tail the arguments after them (the bundles)
   * @return int exit code, -1 when the tool could not start or timed out
   */
  private static function runWithIgnore(array $head, array $ignore, $startMs, array $tail, &$stdout, &$stderr)
  {
    $file = self::ignoreFile($ignore);
    if ($file === false) {
      // no file: the options on the command line, for a list that fits there
      return self::run(array_merge($head, self::ignoreArgs($ignore, $startMs), $tail), $stdout, $stderr);
    }
    try {
      $opts = [];
      if ($file !== null) {
        $opts[] = '--ignore-file=' . $file;
      }
      if ((int)$startMs > 0) {
        $opts[] = '--ignore-start-ms=' . (int)$startMs;
      }
      return self::run(array_merge($head, $opts, $tail), $stdout, $stderr);
    } finally {
      if ($file !== null) {
        @unlink($file);
      }
    }
  }

  /**
   * Build the story of a bundle: what the player did, in a readable order.
   * @param array[] $ignore the ignore list of the target, as for analyze()
   * @return string|null the story as JSON, null on failure (message in $error)
   */
  public static function story($bundle, &$error = null, array $ignore = [], $startMs = 0)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $rc = self::runWithIgnore([self::python(), self::tool('story.py'), '--json'], $ignore, $startMs, [self::bundleDir($bundle)], $out, $err);
    if ($rc !== 0 || !is_array(json_decode($out, true))) {
      $error = trim($err) !== '' ? trim($err) : 'story exited ' . $rc;
      return null;
    }
    return trim($out);
  }

  /**
   * Write the summary of a bundle (what the player did) into summary.json in its cache directory.
   * @param string[] $codes flag codes to look for in the session, plain and encrypted
   * @param array[] $ignore the ignore list of the target, as for analyze()
   * @param int $startMs the ignore start of the target in ms, as for analyze()
   * @return bool true on success, the tool output is returned in $output
   */
  public static function summarize($bundle, array $codes, &$output = null, array $ignore = [], $startMs = 0)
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
    $flags = self::flagsFile($codes);
    if ($flags === false) {
      $output = 'cannot write the flags file';
      return false;
    }
    try {
      $rc = self::runWithIgnore([self::python(), self::tool('summary.py'), '--flags-file', $flags, '-o', $dir . '/summary.json'], $ignore, $startMs, [self::bundleDir($bundle)], $out, $err);
    } finally {
      @unlink($flags);
    }
    $output = trim($out . "\n" . $err);
    return $rc === 0;
  }

  /**
   * The flag codes go in a file of their own, not on the command line where other users of the host see them.
   * @return string|false the path of the file, the caller removes it
   */
  private static function flagsFile(array $codes)
  {
    $flags = tempnam(sys_get_temp_dir(), 'audit-flags-');
    if ($flags === false || file_put_contents($flags, implode("\n", $codes) . "\n") === false) {
      return false;
    }
    chmod($flags, 0600);
    return $flags;
  }

  /**
   * Run a ctf-audit tool with --merge on the bundles of one player and target, as one session.
   * @param string[] $bundles
   * @param string[] $options the options of the tool before the ignore options
   * @return string|null the output of the tool, null on failure (message in $error)
   */
  private static function mergedTool($script, array $bundles, array $options, array $ignore, $startMs, &$error)
  {
    if (self::toolsPath() === '') {
      $error = 'audit_tools_path is not set';
      return null;
    }
    $paths = [];
    foreach ($bundles as $bundle) {
      $paths[] = self::bundleDir($bundle);
    }
    $rc = self::runWithIgnore(array_merge([self::python(), self::tool($script), '--merge'], $options), $ignore, $startMs, $paths, $out, $err);
    if ($rc !== 0) {
      $error = trim($err) !== '' ? trim($err) : "$script exited $rc";
      return null;
    }
    return $out;
  }

  /**
   * analyze() of the bundles of one player and target as one session (analyze.py --merge).
   * @return array|null the analyzer result, null on failure (message in $error)
   */
  public static function analyzeMerged(array $bundles, &$error = null, array $ignore = [], $startMs = 0)
  {
    $out = self::mergedTool('analyze.py', $bundles, ['--json'], $ignore, $startMs, $error);
    $j = $out === null ? null : json_decode($out, true);
    if ($out !== null && !isset($j[0]['score'])) {
      $error = 'analyze --merge gave no result';
    }
    return isset($j[0]['score']) ? $j[0] : null;
  }

  /**
   * story() of the bundles of one player and target as one session (story.py --merge).
   * @return string|null the story as JSON, null on failure (message in $error)
   */
  public static function storyMerged(array $bundles, &$error = null, array $ignore = [], $startMs = 0)
  {
    $out = self::mergedTool('story.py', $bundles, ['--json'], $ignore, $startMs, $error);
    if ($out !== null && !is_array(json_decode($out, true))) {
      $error = 'story --merge gave no result';
      return null;
    }
    return $out === null ? null : trim($out);
  }

  /**
   * summarize() of the bundles of one player and target as one session (summary.py --merge).
   * @param string[] $codes flag codes to look for in the session, plain and encrypted
   * @return string|null the summary as JSON, null on failure (message in $error)
   */
  public static function summarizeMerged(array $bundles, array $codes, &$error = null, array $ignore = [], $startMs = 0)
  {
    $flags = self::flagsFile($codes);
    if ($flags === false) {
      $error = 'cannot write the flags file';
      return null;
    }
    try {
      $out = self::mergedTool('summary.py', $bundles, ['--flags-file', $flags], $ignore, $startMs, $error);
    } finally {
      @unlink($flags);
    }
    if ($out !== null && !is_array(json_decode($out, true))) {
      $error = 'summary --merge gave no result';
      return null;
    }
    return $out === null ? null : trim($out);
  }

  /**
   * @return array|null the summary.json of a bundle as the web sees it, null when there is none
   */
  public static function summaryData($bundle)
  {
    $s = self::cacheContent(self::chrootCacheDir($bundle), 'summary.json');
    if ($s === null) {
      return null;
    }
    $j = json_decode($s, true);
    return is_array($j) ? $j : null;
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
    $rc = self::run([self::python(), self::tool('convert.py'), self::bundleDir($bundle), '-o', $dir, '--execve-markers', '--pure-output'], $out, $err);
    $output = trim($out . "\n" . $err);
    return $rc === 0;
  }
}
