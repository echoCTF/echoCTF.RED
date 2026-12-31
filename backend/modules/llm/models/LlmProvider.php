<?php

namespace app\modules\llm\models;

use Yii;

/**
 * This is the model class for table "llm_provider".
 *
 * @property int $id
 * @property string $name
 * @property string $type
 * @property string|null $base_url
 * @property string|null $api_key
 * @property string $model
 * @property int $context_tokens
 * @property int $max_output_tokens
 * @property int $timeout
 * @property int $disable_thinking
 * @property string|null $parameters
 * @property string $prompt
 * @property int $enabled
 */
class LlmProvider extends \yii\db\ActiveRecord
{
    const TYPES = [
        'openai' => 'OpenAI',
        'anthropic' => 'Anthropic',
        'openai-compatible' => 'OpenAI compatible',
        'anthropic-compatible' => 'Anthropic compatible',
    ];

    /** the addresses of the providers that do not need a base_url */
    const BASE_URLS = [
        'openai' => 'https://api.openai.com/v1',
        'anthropic' => 'https://api.anthropic.com',
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'llm_provider';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'base_url', 'api_key', 'model', 'parameters', 'prompt'], 'trim'],
            [['name', 'type', 'model', 'context_tokens', 'max_output_tokens', 'timeout', 'prompt'], 'required'],
            [['type'], 'in', 'range' => array_keys(self::TYPES)],
            [['base_url'], 'required', 'when' => function ($model) {
                return !isset(self::BASE_URLS[$model->type]);
            }, 'enableClientValidation' => false],
            [['api_key'], 'required', 'when' => function ($model) {
                return isset(self::BASE_URLS[$model->type]);
            }, 'enableClientValidation' => false],
            [['base_url'], 'match', 'pattern' => '#^https?://[^\s/]+#i'],
            [['context_tokens', 'max_output_tokens'], 'integer', 'min' => 1, 'max' => 4294967295],
            [['max_output_tokens'], 'compare', 'compareAttribute' => 'context_tokens', 'operator' => '<', 'type' => 'number', 'enableClientValidation' => false],
            // 0 waits with no limit, curl takes no more than the max
            [['timeout'], 'integer', 'min' => 0, 'max' => 2147483],
            [['disable_thinking', 'enabled'], 'boolean'],
            [['name', 'base_url', 'api_key', 'model'], 'string', 'max' => 255],
            [['name'], 'unique'],
            [['parameters'], 'default', 'value' => null],
            [['parameters'], 'string'],
            [['parameters'], 'validateParameters'],
            [['prompt'], 'string', 'max' => 16000],
        ];
    }

    /**
     * The parameters are added to the request, so they have to be a JSON object.
     */
    public function validateParameters($attribute)
    {
        if (!json_decode($this->$attribute) instanceof \stdClass) {
            $this->addError($attribute, Yii::t('app', '{attribute} must be a JSON object, for example {example}', ['attribute' => $this->getAttributeLabel($attribute), 'example' => '{"reasoning_effort": "low"}']));
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'name' => Yii::t('app', 'Name'),
            'type' => Yii::t('app', 'Type'),
            'base_url' => Yii::t('app', 'Base URL'),
            'api_key' => Yii::t('app', 'API key'),
            'model' => Yii::t('app', 'Model'),
            'context_tokens' => Yii::t('app', 'Context tokens'),
            'max_output_tokens' => Yii::t('app', 'Max output tokens'),
            'timeout' => Yii::t('app', 'Timeout'),
            'disable_thinking' => Yii::t('app', 'Disable thinking'),
            'parameters' => Yii::t('app', 'Parameters'),
            'prompt' => Yii::t('app', 'Prompt'),
            'enabled' => Yii::t('app', 'Enabled'),
        ];
    }

    /**
     * {@inheritdoc}
     * @return LlmProviderQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new LlmProviderQuery(get_called_class());
    }

    /**
     * The providers a moderator can choose from, for the places that ask an LLM.
     * @return string[] id => name and model, empty while the LLM module is off
     */
    public static function options()
    {
        if (Yii::$app->sys->module_llm_enabled !== true) {
            return [];
        }
        $options = [];
        foreach (static::find()->enabled()->orderBy(['name' => SORT_ASC])->all() as $provider) {
            $options[$provider->id] = $provider->name . ' (' . $provider->model . ')';
        }
        return $options;
    }

    /**
     * @return string the address of the API, without a slash at the end
     */
    public function getUrl()
    {
        return rtrim((string)$this->base_url === '' ? (self::BASE_URLS[$this->type] ?? '') : $this->base_url, '/');
    }

    /**
     * @return bool true when the provider is asked with the Anthropic API, false with the OpenAI one
     */
    public function getIsAnthropic()
    {
        return in_array($this->type, ['anthropic', 'anthropic-compatible'], true);
    }
}
