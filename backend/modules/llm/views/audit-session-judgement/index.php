<?php

use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\grid\GridView;
use yii\widgets\Pjax;
use app\modules\llm\models\AuditSessionJudgement;
/* @var $this yii\web\View */
/* @var $searchModel app\modules\llm\models\AuditSessionJudgementSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'LLM Judgements');
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-session-judgement-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a(Yii::t('app', 'Create LLM Judgement'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            'id',
            [
                'attribute' => 'audit_session_id',
                'format' => 'raw',
                'value' => function ($model) {
                    return $model->audit_session_id === null ? null : Html::a($model->audit_session_id, ['/moderation/audit/view', 'id' => $model->audit_session_id], ['data-pjax' => '0']);
                },
            ],
            [
                'attribute' => 'audit_pair_id',
                'format' => 'raw',
                'value' => function ($model) {
                    return $model->audit_pair_id === null ? null : Html::a($model->audit_pair_id, ['/moderation/audit/pair', 'id' => $model->audit_pair_id], ['data-pjax' => '0']);
                },
            ],
            'provider_name',
            'model',
            [
                'attribute' => 'verdict',
                'filter' => array_combine(AuditSessionJudgement::VERDICTS, AuditSessionJudgement::VERDICTS) + ['failed' => 'failed'],
                'format' => 'raw',
                'value' => function ($model) {
                    return $this->render('_verdict', ['model' => $model]);
                },
            ],
            [
                'attribute' => 'reasoning',
                'value' => function ($model) {
                    return StringHelper::truncate((string)$model->reasoning, 100);
                },
            ],
            [
                'attribute' => 'error',
                'value' => function ($model) {
                    return StringHelper::truncate((string)$model->error, 100);
                },
            ],
            [
                'attribute' => 'duration',
                'format' => 'raw',
                'value' => function ($model) {
                    return $model->duration === null ? null : Html::tag('abbr', $model->duration, ['title' => Yii::$app->formatter->asDuration($model->duration)]);
                },
            ],
            'created_at',

            [
                'class' => 'yii\grid\ActionColumn',
                'header' => Html::a(
                    '<i class="bi bi-trash-fill"></i>',
                    ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
                    [
                        'title' => Yii::t('app', 'Mass Delete judgements'),
                        'data-pjax' => '0',
                        'data-method' => 'post',
                        'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered judgements?'),
                    ]
                ),
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
