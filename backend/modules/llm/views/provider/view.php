<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\modules\llm\models\LlmProvider;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\LlmProvider */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'LLM Providers'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="llm-provider-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => Yii::t('app', 'Are you sure you want to delete this item?'),
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'name',
            [
                'attribute' => 'type',
                'value' => LlmProvider::TYPES[$model->type] ?? $model->type,
            ],
            'base_url',
            'model',
            'context_tokens',
            'max_output_tokens',
            'timeout',
            'disable_thinking:boolean',
            'parameters:ntext',
            'prompt:ntext',
            'enabled:boolean',
            [
                'label' => Yii::t('app', 'Examples'),
                'visible' => !isset(LlmProvider::BASE_URLS[$model->type]),
                'format' => 'raw',
                'value' => function ($model) {
                    $url = parse_url($model->url);
                    $host = $url['host'] ?? '';
                    $port = $url['port'] ?? (stripos($model->url, 'https') === 0 ? 443 : 80);
                    $server = [escapeshellarg($model->model), $model->context_tokens, escapeshellarg(trim($host, '[]')), $port];
                    // the key is shown only on the form
                    $key = (string)$model->api_key === '' ? '' : " \\\n--api-key API_KEY";
                    $cmd = "# llama.cpp\nllama-server \\\n--model /path/to/model.gguf \\\n--alias %s \\\n--ctx-size %s \\\n--host %s \\\n--port %s" . $key;
                    $params = $server;
                    // vLLM does not read the key that is sent to an Anthropic compatible provider
                    if (!$model->isAnthropic || $key === '') {
                        $cmd .= "\n\n# vLLM\nvllm serve /path/to/model \\\n--served-model-name %s \\\n--max-model-len %s \\\n--host %s \\\n--port %s" . $key;
                        $params = array_merge($params, $server);
                    }
                    $cmd .= "\n\n# Ollama\nOLLAMA_HOST=%s OLLAMA_CONTEXT_LENGTH=%s ollama serve\nOLLAMA_HOST=%s ollama pull %s";
                    $address = escapeshellarg($host . ':' . $port);
                    array_push($params, $address, $model->context_tokens, $address, escapeshellarg($model->model));
                    return '<pre>' . Html::encode(vsprintf($cmd, $params)) . '</pre>';
                }
            ],
        ],
    ]) ?>

</div>
