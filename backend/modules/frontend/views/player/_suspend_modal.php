<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use app\modules\frontend\models\PlayerSuspend;

/** @var yii\web\View $this */

$model = new PlayerSuspend();
$url = Url::to(['/frontend/player/set-suspended', 'id' => '__ID__']);
$this->registerJs('
(function () {
  var modal = document.getElementById("suspend-modal");
  var url = ' . Json::htmlEncode($url) . ';
  document.body.appendChild(modal);
  modal.addEventListener("show.bs.modal", function (e) {
    var button = e.relatedTarget;
    modal.querySelector("form").action = url.replace("__ID__", button.getAttribute("data-player-id"));
    modal.querySelector(".suspend-username").textContent = button.getAttribute("data-username");
  });
})();
');
?>
<div class="modal fade" id="suspend-modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= Html::beginForm(['/frontend/player/set-suspended', 'id' => 0], 'post') ?>
      <div class="modal-header">
        <h5 class="modal-title">Suspend player <b class="suspend-username"></b></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <?= Html::activeLabel($model, 'message', ['class' => 'form-label']) ?>
          <?= Html::activeTextarea($model, 'message', ['class' => 'form-control', 'rows' => 4]) ?>
          <div class="form-text">Shown to the player on the suspended page, together with the default message</div>
        </div>
        <div class="mb-3">
          <?= Html::activeLabel($model, 'reason', ['class' => 'form-label']) ?>
          <?= Html::activeTextarea($model, 'reason', ['class' => 'form-control', 'rows' => 4]) ?>
          <div class="form-text">Only administrators can see this</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Suspend</button>
      </div>
      <?= Html::endForm() ?>
    </div>
  </div>
</div>
