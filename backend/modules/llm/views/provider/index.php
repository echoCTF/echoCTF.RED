<?php

use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\grid\GridView;
use yii\widgets\Pjax;
use app\modules\llm\models\LlmProvider;
/* @var $this yii\web\View */
/* @var $searchModel app\modules\llm\models\LlmProviderSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'LLM Providers');
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="llm-provider-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create LLM Provider'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            'id',
            'name',
            [
                'attribute' => 'type',
                'filter' => LlmProvider::TYPES,
                'value' => function ($model) {
                    return LlmProvider::TYPES[$model->type] ?? $model->type;
                },
            ],
            'base_url',
            'model',
            'context_tokens',
            'max_output_tokens',
            'timeout',
            [
                'attribute' => 'disable_thinking',
                'format' => 'boolean',
                'filter' => [1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')],
            ],
            'parameters:ntext',
            [
                'attribute' => 'prompt',
                'value' => function ($model) {
                    return StringHelper::truncate((string)$model->prompt, 100);
                },
            ],
            [
                'attribute' => 'enabled',
                'format' => 'boolean',
                'filter' => [1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')],
            ],

            [
                'class' => 'yii\grid\ActionColumn',
                'header' => Html::a(
                    '<i class="bi bi-trash-fill"></i>',
                    ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
                    [
                        'title' => Yii::t('app', 'Mass Delete providers'),
                        'data-pjax' => '0',
                        'data-method' => 'post',
                        'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered providers?'),
                    ]
                ),
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
