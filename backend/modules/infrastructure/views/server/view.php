<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\components\tabsx\TabsX;
use yii\widgets\DetailView;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;

/* @var $this yii\web\View */
/* @var $model app\modules\infrastructure\models\Server */
/* @var $disk array */
/* @var $info array */
/* @var $error string|null */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Servers'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$isDocker = $model->service === 'docker';
\yii\web\YiiAsset::register($this);
?>
<div class="server-view">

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
<div class="row">
  <div class="col-lg-5">
    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'name',
            'ipoctet',
            'network',
            'description:ntext',
            'service',
            'connstr',
            'ssl:boolean',
            'timeout',
            'provider_id',
        ],
    ]) ?>
  </div>
  <div class="col-lg-7">
      <?= TabsX::widget([
        'position' => TabsX::POS_ABOVE,
        'align' => TabsX::ALIGN_LEFT,
        'encodeLabels' => false,
        'pluginOptions' => [
          'enableCache' => false,
          'cacheTimeout' => 10000
        ],
        'items' => [
          [
            'label' => '<i class="fas fa-hdd"></i> ' . Yii::t('app', 'Usage'),
            'content' => $this->render('view/_usage', ['disk' => $disk, 'info' => $info, 'error' => $error]),
            'headerOptions' => ['style' => 'font-weight:bold'],
            'options' => ['id' => 'usage-tab'],
            'active' => $isDocker,
            'visible' => $isDocker,
          ],
          [
            'label' => '<i class="fas fa-server"></i> ' . Yii::t('app', 'Instances'),
            'content' => GridView::widget([
                'dataProvider' => new ArrayDataProvider([
                  'id' => 'teamInstances',
                  'allModels' => $model->targetInstances,
                  'sort' => [
                    'sortParam' => 'teamInstance',
                    'attributes' => ['player_id', 'target_id'],
                  ],
                  'pagination' => [
                    'pageSize' => 20,
                  ],
                ]),
                'columns' => [
                  ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'player'],
                  [
                    'attribute' => 'target.name',
                    'label' => 'Target'
                  ],
                  [
                    'attribute' => 'ipoctet',
                    'label' => 'IP'
                  ],
                  [
                    'attribute' => 'reboot',
                    'label' => 'Status',
                    'value'=>'rebootVal'
                  ],
                  'created_at',
                  'updated_at'
                ],
              ]),
            'headerOptions' => ['style' => 'font-weight:bold'],
            'options' => ['id' => 'instances-tab'],
          ],
          [
            'label' => '<i class="fas fa-cubes"></i> ' . Yii::t('app', 'Containers'),
            'headerOptions' => ['style' => 'font-weight:bold'],
            'linkOptions' => ['data-url' => Url::to(['containers', 'id' => $model->id])],
            'options' => ['id' => 'containers-tab'],
            'visible' => $isDocker,
          ],
          [
            'label' => '<i class="fas fa-layer-group"></i> ' . Yii::t('app', 'Images'),
            'headerOptions' => ['style' => 'font-weight:bold'],
            'linkOptions' => ['data-url' => Url::to(['images', 'id' => $model->id])],
            'options' => ['id' => 'images-tab'],
            'visible' => $isDocker,
          ],
        ],
      ]) ?>

  </div>
</div>

</div>
