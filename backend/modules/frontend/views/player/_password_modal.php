<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */

$url = Url::to(['/frontend/player/set-password', 'id' => '__ID__']);
$this->registerJs('
(function () {
  var modal = document.getElementById("password-modal");
  var url = ' . Json::htmlEncode($url) . ';
  document.body.appendChild(modal);
  modal.addEventListener("show.bs.modal", function (e) {
    var button = e.relatedTarget;
    modal.querySelector("form").action = url.replace("__ID__", button.getAttribute("data-player-id"));
    modal.querySelector(".password-username").textContent = button.getAttribute("data-username");
    modal.querySelector("input[name=new_password]").value = "";
  });
})();
');
?>
<div class="modal fade" id="password-modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= Html::beginForm(['/frontend/player/set-password', 'id' => 0], 'post') ?>
      <div class="modal-header">
        <h5 class="modal-title">Change password of <b class="password-username"></b></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <?= Html::label('New password', 'password-modal-new-password', ['class' => 'form-label']) ?>
          <?= Html::textInput('new_password', '', ['id' => 'password-modal-new-password', 'class' => 'form-control', 'autocomplete' => 'off', 'required' => true]) ?>
          <div class="form-text">The player auth_key is also reset, which logs the player out</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Change password</button>
      </div>
      <?= Html::endForm() ?>
    </div>
  </div>
</div>
