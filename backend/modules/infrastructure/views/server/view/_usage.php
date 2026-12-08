<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;

/* @var $this yii\web\View */
/* @var $disk array */
/* @var $info array */
/* @var $error string|null */
?>
<h5><?= Yii::t('app', 'Usage') ?></h5>
<?php if ($error !== null) : ?>
  <div class="alert alert-danger"><?= Yii::t('app', 'Failed to connect to the docker API.') ?> <b><?= Html::encode($error) ?></b></div>
<?php else : ?>
  <?php foreach (['host' => 'Host', 'docker' => 'Docker', 'counts' => 'Counts'] as $section => $title) : ?>
    <h6><?= Yii::t('app', $title) ?></h6>
    <table class="table table-sm">
      <colgroup>
        <col style="width: 25%">
        <col>
      </colgroup>
      <?php foreach ($info[$section] as $label => $value) : ?>
        <tr>
          <th><?= Yii::t('app', $label) ?></th>
          <td><?= $label === 'Memory' ? Yii::$app->formatter->asShortSize($value) : (is_bool($value) ? Yii::$app->formatter->asBoolean($value) : Html::encode($value)) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endforeach; ?>
  <?php if (!empty($info['warnings'])) : ?>
    <div class="alert alert-warning">
      <?php foreach ($info['warnings'] as $warning) : ?>
        <div><?= Html::encode($warning) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?= GridView::widget([
    'id' => 'server-disk-usage',
    'dataProvider' => new ArrayDataProvider([
      'allModels' => $disk,
      'sort' => false,
      'pagination' => false,
    ]),
    'columns' => [
      ['attribute' => 'type', 'label' => Yii::t('app', 'Disk usage')],
      'total',
      'active',
      'size:shortSize',
    ],
  ]) ?>
<?php endif; ?>