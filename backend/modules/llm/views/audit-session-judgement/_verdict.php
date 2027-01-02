<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\AuditSessionJudgement */
$badges = ['agent' => 'danger', 'human' => 'success'];
?>
<?php if ($model->verdict === null) : ?>
<span class="badge text-dark" style="background-color:var(--bs-orange)">failed</span>
<?php else : ?>
<span class="badge bg-<?= $badges[$model->verdict] ?? 'secondary' ?>"><?= Html::encode($model->verdict) ?></span>
<?php endif; ?>
