<?php

namespace app\modules\llm\components;

use Yii;
use yii\httpclient\Client;
use app\modules\llm\models\LlmProvider;

/**
 * Asks an LLM provider one question and returns its answer.
 *
 * @example
 * ```
 * $answer = LlmClient::ask($provider, $instructions, $text, ['verdict' => ['yes', 'no'], 'reasoning' => null], $error);
 * ```
 */
class LlmClient
{
  /** version of the Anthropic API */
  const ANTHROPIC_VERSION = '2023-06-01';

  /** bytes counted as one token, to keep a text inside the context of a model */
  const BYTES_PER_TOKEN = 3;

  /**
   * @param LlmProvider $provider
   * @param string $instructions what the LLM has to do
   * @param string $text the data it has to do it with
   * @param array $fields the fields the JSON answer must have: name => list of the values it can have, null for any value
   * @param string|null $error why there is no answer
   * @return array|null the fields of the answer, null when there is none
   */
  public static function ask(LlmProvider $provider, $instructions, $text, array $fields, &$error = null)
  {
    $error = null;
    if (strlen($text) > self::maxBytes($provider, $instructions, $fields)) {
      $error = 'The text does not fit in the context of ' . $provider->name . '.';
      return null;
    }
    $instructions = self::instructions($instructions, $fields);
    try {
      // curl checks the TLS certificate of the provider and its timeout is for the whole request, the default transport does neither
      $response = (new Client(['transport' => 'yii\httpclient\CurlTransport']))->createRequest()
        ->setMethod('POST')
        ->setUrl($provider->url . ($provider->isAnthropic ? '/v1/messages' : '/chat/completions'))
        ->setHeaders(self::headers($provider))
        ->setOptions([
          'timeout' => (int)$provider->timeout,
          // with no limit, a provider that is gone is still noticed
          'tcp_keepalive' => 1,
        ])
        ->setContent(json_encode(self::body($provider, $instructions, $text), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR))
        ->send();
      $data = json_decode($response->content, true);
      if (!$response->isOk) {
        $message = $data['error']['message'] ?? $data['error'] ?? $response->content;
        $error = 'HTTP ' . $response->statusCode . ' from ' . $provider->name . ': ' . mb_strimwidth(is_string($message) ? $message : json_encode($message), 0, 500, '...');
        return null;
      }
    } catch (\Throwable $e) {
      Yii::error('LLM request to ' . $provider->name . ' failed: ' . $e->getMessage(), __METHOD__);
      $error = 'The request to ' . $provider->name . ' failed: ' . $e->getMessage();
      return null;
    }
    $answer = $provider->isAnthropic ? self::anthropicText($data, $error) : self::openaiText($data, $error);
    return $answer === null ? null : self::fields($answer, $fields, $error);
  }

  /**
   * @param LlmProvider $provider
   * @param string $instructions
   * @param array $fields as for ask()
   * @return int the longest text ask() accepts with these instructions
   */
  public static function maxBytes(LlmProvider $provider, $instructions, array $fields)
  {
    return max(0, ($provider->context_tokens - $provider->max_output_tokens) * self::BYTES_PER_TOKEN - strlen(self::instructions($instructions, $fields)));
  }

  /**
   * @param string|null $error of ask()
   * @return bool true when the provider refused the text because it has more tokens than the context of the model
   */
  public static function isTooLong($error)
  {
    return (bool)preg_match('/^HTTP 4\d\d .*(context|too long)/is', (string)$error);
  }

  private static function instructions($instructions, array $fields)
  {
    $lines = [];
    foreach ($fields as $name => $values) {
      $lines[] = '"' . $name . '"' . ($values === null ? '' : ': one of "' . implode('", "', $values) . '"');
    }
    return $instructions . "\n\nAnswer with one JSON object and nothing else, no text before or after it. It must have these fields:\n" . implode("\n", $lines);
  }

  private static function headers(LlmProvider $provider)
  {
    $headers = ['Content-Type' => 'application/json'];
    if ($provider->isAnthropic) {
      $headers['anthropic-version'] = self::ANTHROPIC_VERSION;
    }
    if ((string)$provider->api_key !== '') {
      if ($provider->isAnthropic) {
        $headers['x-api-key'] = $provider->api_key;
      } else {
        $headers['Authorization'] = 'Bearer ' . $provider->api_key;
      }
    }
    return $headers;
  }

  private static function body(LlmProvider $provider, $instructions, $text)
  {
    if ($provider->isAnthropic) {
      return self::extra($provider) + [
        'model' => $provider->model,
        'max_tokens' => (int)$provider->max_output_tokens,
        'system' => $instructions,
        'messages' => [
          ['role' => 'user', 'content' => $text],
        ],
      ];
    }
    return self::extra($provider) + [
      'model' => $provider->model,
      'max_completion_tokens' => (int)$provider->max_output_tokens,
      'messages' => [
        ['role' => 'system', 'content' => $instructions],
        ['role' => 'user', 'content' => $text],
      ],
    ];
  }

  /**
   * @return array the fields the provider adds to the request: its parameters and what turns the thinking off
   */
  private static function extra(LlmProvider $provider)
  {
    // the objects inside stay objects, an empty one is not sent as a list
    $parameters = (array)json_decode((string)$provider->parameters);
    if (!$provider->disable_thinking) {
      return $parameters;
    }
    $fields = $provider->isAnthropic ? ['thinking' => ['type' => 'disabled']] : ['reasoning_effort' => 'none'];
    if (!isset(LlmProvider::BASE_URLS[$provider->type])) {
      // servers like llama.cpp and vLLM turn it off in the chat template of the model
      $fields['chat_template_kwargs'] = ['enable_thinking' => false];
    }
    return $parameters + $fields;
  }

  /**
   * @return string|null the text of an answer of the Anthropic API, null when it was refused or cut
   */
  private static function anthropicText($data, &$error)
  {
    $reason = $data['stop_reason'] ?? null;
    if ($reason !== 'end_turn') {
      $error = self::stopped($reason);
      return null;
    }
    $text = '';
    foreach ((array)($data['content'] ?? []) as $block) {
      if (($block['type'] ?? '') === 'text') {
        $text .= $block['text'] ?? '';
      }
    }
    return $text;
  }

  /**
   * @return string|null the text of an answer of the OpenAI API, null when it was refused or cut
   */
  private static function openaiText($data, &$error)
  {
    $choice = $data['choices'][0] ?? [];
    if (!empty($choice['message']['refusal'])) {
      $error = self::stopped('refusal');
      return null;
    }
    if (($choice['finish_reason'] ?? null) !== 'stop') {
      $error = self::stopped($choice['finish_reason'] ?? null);
      return null;
    }
    return (string)($choice['message']['content'] ?? '');
  }

  private static function stopped($reason)
  {
    switch ($reason) {
      case 'refusal':
      case 'content_filter':
        return 'The LLM refused to answer.';
      case 'max_tokens':
      case 'length':
        return 'The answer was cut, it is longer than the max output tokens of the provider.';
    }
    return 'The LLM gave no complete answer' . (is_string($reason) ? ' (' . $reason . ').' : '.');
  }

  /**
   * @return array|null the fields of the JSON object in the text, null when it is not JSON or a field is missing or wrong
   */
  private static function fields($text, array $fields, &$error)
  {
    // some models put the JSON in a code block
    $json = json_decode(preg_replace('/^\s*```(?:json)?\s*(.*?)\s*```\s*$/s', '$1', $text), true);
    if (!is_array($json)) {
      $error = 'The answer of the LLM is not JSON.';
      return null;
    }
    foreach ($fields as $name => $values) {
      if (!isset($json[$name]) || ($values !== null && !in_array($json[$name], $values, true))) {
        $error = 'The answer of the LLM has no valid "' . $name . '".';
        return null;
      }
    }
    return array_intersect_key($json, $fields);
  }
}
