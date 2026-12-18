<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $ip string|null */
/* @var $results array|null */
/* @var $error string|null */

$this->title = 'IP Check';
$this->params['breadcrumbs'][] = ['label' => 'Moderation', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
]);
echo yii\helpers\Markdown::process($this->render('help/' . $this->context->action->id), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="abuser-ip-check">
  <h1><?= Html::encode($this->title) ?></h1>

  <?php if ($error !== null): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
  <?php endif; ?>

  <?= Html::beginForm(['ip-check'], 'get') ?>
  <div class="form-group">
    <label for="ip">IP address or IPv4 CIDR</label>
    <input type="text" name="ip" id="ip" class="form-control"
      value="<?= Html::encode($ip) ?>" placeholder="e.g. 192.0.2.1 or 192.0.2.0/24">
  </div>
  <button type="submit" class="btn btn-primary">Check IP</button>
  <?= Html::endForm() ?>

  <?php if ($results !== null): ?>
    <hr>
    <h2>Results for <?= Html::encode($ip) ?></h2>

    <?php foreach ($results as $label => $bundle):
      $origTitle  = $this->title;
      $origCrumbs = $this->params['breadcrumbs'];
    ?>
      <h3><?= ucfirst($label) ?> matches</h3>

      <?= $this->render($bundle['view'], [
        'searchModel'  => $bundle['searchModel'],
        'dataProvider' => $bundle['dataProvider'],
      ]) ?>

    <?php
      $this->title = $origTitle;
      $this->params['breadcrumbs'] = $origCrumbs;
    endforeach; ?>
  <?php endif; ?>
</div>