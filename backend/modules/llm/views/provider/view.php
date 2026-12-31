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
        ],
    ]) ?>

</div>
