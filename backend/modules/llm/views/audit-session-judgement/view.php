<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\AuditSessionJudgement */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'LLM Judgements'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="audit-session-judgement-view">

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
            [
                'attribute' => 'audit_session_id',
                'format' => 'raw',
                'value' => $model->audit_session_id === null ? null : Html::a($model->audit_session_id, ['/moderation/audit/view', 'id' => $model->audit_session_id]),
            ],
            [
                'attribute' => 'audit_pair_id',
                'format' => 'raw',
                'value' => $model->audit_pair_id === null ? null : Html::a($model->audit_pair_id, ['/moderation/audit/pair', 'id' => $model->audit_pair_id]),
            ],
            'provider_name',
            'model',
            [
                'attribute' => 'verdict',
                'format' => 'raw',
                'value' => $this->render('_verdict', ['model' => $model]),
            ],
            'reasoning:ntext',
            'error:ntext',
            'duration:duration',
            'created_at',
        ],
    ]) ?>

</div>
