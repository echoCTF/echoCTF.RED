<?php

namespace app\services;

use Yii;
use yii\httpclient\Client;

/**
 * Asks the ws-server HTTP interface which players are connected.
 *
 * Uses the same `serverPublisher` config as ServerPublisher (url, token,
 * timeout, maxRetries, backoffMs). Never throws: on any failure it logs the
 * error and returns null, so callers can tell "could not ask" apart from an
 * empty answer.
 *
 * @package app\services
 * @example
 * ```
 * $ws = new WsServerClient(Yii::$app->params['serverPublisher']);
 * $ws->count();          // ['players' => 2, 'connections' => 3] or null
 * $ws->players();        // ['1', '7'] or null
 * $ws->isConnected(7);   // true, false or null
 * ```
 */
class WsServerClient
{
  /** @var string ws-server base URL */
  private string $url;

  /** @var string Bearer token used for the Authorization header */
  private string $bearerToken;

  /** @var int HTTP request timeout in seconds */
  private int $timeout;

  /** @var int Maximum number of retry attempts after the initial request */
  private int $maxRetries;

  /** @var int Base backoff delay in milliseconds */
  private int $backoffMs;

  /**
   * @param array{
   *     url: string,
   *     token: string,
   *     timeout?: int,
   *     maxRetries?: int,
   *     backoffMs?: int
   * } $config
   */
  public function __construct(array $config)
  {
    $this->url         = rtrim((string) ($config['url'] ?? ''), '/');
    $this->bearerToken = (string) ($config['token'] ?? '');
    $this->timeout     = (int) ($config['timeout'] ?? 5);
    $this->maxRetries  = (int) ($config['maxRetries'] ?? 3);
    $this->backoffMs   = (int) ($config['backoffMs'] ?? 200);
  }

  /**
   * Number of connected players and of their websocket connections.
   *
   * @return array{players: int, connections: int}|null null on failure
   */
  public function count(): ?array
  {
    $data = $this->get('/players/count');
    if (!is_array($data) || !is_int($data['players'] ?? null) || !is_int($data['connections'] ?? null)) {
      return null;
    }
    return ['players' => $data['players'], 'connections' => $data['connections']];
  }

  /**
   * Ids of the connected players, sorted.
   *
   * @return string[]|null null on failure
   */
  public function players(): ?array
  {
    $data = $this->get('/players');
    if (!is_array($data) || !is_array($data['players'] ?? null)) {
      return null;
    }
    return array_map('strval', array_values($data['players']));
  }

  /**
   * Whether the given player has at least one websocket connection.
   *
   * @param int|string $playerId
   * @return bool|null null on failure
   */
  public function isConnected($playerId): ?bool
  {
    $data = $this->get('/players/connected', ['player_id' => (string) $playerId]);
    if (!is_array($data) || !is_bool($data['connected'] ?? null)) {
      return null;
    }
    return $data['connected'];
  }

  /**
   * GET a ws-server path and return the decoded JSON object, retrying like
   * ServerPublisher::publish().
   *
   * @param string $path
   * @param array  $query
   * @return array|null null on failure
   */
  private function get(string $path, array $query = []): ?array
  {
    if ($this->url === '' || $this->bearerToken === '') {
      Yii::error('WsServerClient config "url" and "token" are required.', __METHOD__);
      return null;
    }

    $url = $this->url . $path . ($query ? '?' . http_build_query($query) : '');
    $client = new Client();
    $attempt = 0;

    while (true) {
      try {
        $response = $client->createRequest()
          ->setMethod('GET')
          ->setUrl($url)
          ->setHeaders(['Authorization' => 'Bearer ' . $this->bearerToken])
          ->setOptions([CURLOPT_TIMEOUT => $this->timeout])
          ->send();

        if (!$response->isOk) {
          throw new \RuntimeException('HTTP ' . $response->statusCode . ' [' . trim($response->content) . ']');
        }

        $data = json_decode($response->content, true);
        if (!is_array($data)) {
          throw new \UnexpectedValueException('Invalid JSON from ws-server');
        }
        return $data;
      } catch (\Throwable $e) {
        Yii::error([
          'message' => 'ws-server request failed',
          'attempt' => $attempt + 1,
          'path'    => $path,
          'error'   => $e->getMessage(),
        ], __METHOD__);

        if ($attempt >= $this->maxRetries) {
          return null;
        }

        usleep($this->backoffMs * (2 ** $attempt) * 1000);
        $attempt++;
      }
    }
  }
}
