<?php

namespace app\services;

use yii\httpclient\Client;
use Yii;
use yii\base\InvalidConfigException;
use yii\web\ServerErrorHttpException;

/**
 * Service responsible for publishing events to an external server endpoint.
 *
 * @package app\services
 * @example
 * ```
 * $publisher = new ServerPublisher(Yii::$app->params['serverPublisher']);
 * $publisher->publish('player1', 'score_update', ['score' => 42]);
 * ```
 */
class ServerPublisher
{
  /**
   * Target endpoint URL.
   *
   * @var string
   */
  private string $url;

  /**
   * Websocket endpoint
   *
   * @var string
   */
  private string $wsEndpoint;

  /**
   * Bearer token used for Authorization header.
   *
   * @var string
   */
  private string $bearerToken;

  /**
   * HTTP request timeout in seconds.
   *
   * @var int
   */
  private int $timeout;

  /**
   * Maximum number of retry attempts after the initial request.
   *
   * @var int
   */
  private int $maxRetries;

  /**
   * Base backoff delay in milliseconds.
   *
   * @var int
   */
  private int $backoffMs;

  /**
   * ServerPublisher constructor.
   *
   * @param array{
   *     url: string,
   *     token: string,
   *     timeout?: int,
   *     maxRetries?: int,
   *     backoffMs?: int
   * } $config
   *
   * @throws InvalidConfigException
   */
  public function __construct(array $config)
  {
    if (empty($config['url'])) {
      throw new InvalidConfigException('ServerPublisher config "url" is required.');
    }
    if (empty($config['wsEndpoint'])) {
      throw new InvalidConfigException('ServerPublisher config "wsEndpoint" is required.');
    }

    if (empty($config['token'])) {
      throw new InvalidConfigException('ServerPublisher config "token" is required.');
    }

    $this->url         = $config['url'] ?? 'http://localhost:8888';
    $this->wsEndpoint  = $config['wsEndpoint'];
    $this->bearerToken = $config['token'] ?? 'server123token';
    $this->timeout     = $config['timeout'] ?? 5;
    $this->maxRetries  = $config['maxRetries'] ?? 3;
    $this->backoffMs   = $config['backoffMs'] ?? 200;
  }

  /**
   * Tell a player's browser that the state of a target changed (instance or
   * on-demand power state), so the page refreshes the target IP and card.
   * Never throws: a failed publish must not interrupt the caller (eg. cron loops).
   *
   * @param int|null $playerId
   * @param int      $targetId
   * @return bool true when the event was published
   */
  public static function targetUpdated($playerId, $targetId): bool
  {
    if (empty($playerId) || empty($targetId)) {
      return false;
    }
    try {
      (new self(Yii::$app->params['serverPublisher']))->publish((string) $playerId, 'target', ['id' => (int) $targetId]);
      return true;
    } catch (\Throwable $e) {
      Yii::error('Failed to publish target update: ' . $e->getMessage(), __METHOD__);
      return false;
    }
  }

  /**
   * Publish an event to the remote server.
   *
   * @param string $playerId
   * @param string $event
   * @param array  $payload
   *
   * @return array
   *
   * @throws ServerErrorHttpException When publishing fails after retries.
   */
  public function publish(string $playerId, string $event, array $payload): array
  {
    $client = new Client();
    $attempt = 0;
    $lastException = null;

    while ($attempt <= $this->maxRetries) {
      try {
        $response = $client->createRequest()
          ->setMethod('POST')
          ->setUrl($this->url.'/publish')
          ->setHeaders([
            'Authorization' => 'Bearer ' . $this->bearerToken,
            'Content-Type'  => 'application/json',
          ])
          ->setOptions([
            'timeout' => $this->timeout,
          ])
          ->setContent(json_encode([
            'player_id' => $playerId,
            'event'     => $event,
            'payload'   => $payload,
          ]))
          ->send();

        if ($response->isOk) {
          return $response->data ?? [];
        }

        throw new ServerErrorHttpException(
          'Remote server error: HTTP ' . $response->statusCode . ' [' . trim($response->content) . ']'
        );
      } catch (\Throwable $e) {
        $lastException = $e;

        Yii::error([
          'message'   => 'Server publish attempt failed',
          'attempt'   => $attempt + 1,
          'playerId'  => $playerId,
          'event'     => $event,
          'error'     => $e->getMessage(),
        ], __METHOD__);

        if ($attempt >= $this->maxRetries) {
          break;
        }

        usleep($this->backoffMs * (2 ** $attempt) * 1000);
      }

      $attempt++;
    }

    throw new ServerErrorHttpException(
      'Server publish failed after ' . ($this->maxRetries + 1) . ' attempts. Last error: ' . $lastException->getMessage(),
      0,
      $lastException
    );
  }
}
