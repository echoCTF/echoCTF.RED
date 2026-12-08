<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $notifyDefault boolean whether the "Also notify the player" checkbox starts ticked */

$notifyDefault = !empty($notifyDefault);
?>
<div class="modal fade" id="zero-headshot-modal" tabindex="-1" aria-labelledby="zero-headshot-modal-title" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= Html::beginForm('', 'post', ['id' => 'zero-headshot-form']) ?>
      <div class="modal-header">
        <h5 class="modal-title" id="zero-headshot-modal-title"><i class="bi bi-stopwatch"></i> Zero out headshot</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p id="zero-headshot-modal-description"></p>
        <div class="mb-3">
          <label for="zero-headshot-message" class="form-label">Message (optional, shown on the activity stream)</label>
          <textarea class="form-control" id="zero-headshot-message" name="message" rows="3" maxlength="200"></textarea>
        </div>
        <div class="form-check">
          <?= Html::checkbox('notify', $notifyDefault, ['value' => 1, 'class' => 'form-check-input', 'id' => 'zero-headshot-notify']) ?>
          <label class="form-check-label" for="zero-headshot-notify">Also notify the player</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Zero out</button>
      </div>
      <?= Html::endForm() ?>
    </div>
  </div>
</div>
<?php
$this->registerJs(
  <<<'JS'
// move the modal to the body, it may have been rendered inside an ajax loaded tab
var modal = $('#zero-headshot-modal');
$('body > #zero-headshot-modal').remove();
modal.appendTo('body');
$(document).off('click.zeroHeadshot').on('click.zeroHeadshot', 'a.zero-headshot', function (e) {
  e.preventDefault();
  var link = $(this);
  $('#zero-headshot-form').attr('action', link.attr('href'));
  $('#zero-headshot-modal-description').text(link.data('description') || '');
  $('#zero-headshot-message').val('');
  bootstrap.Modal.getOrCreateInstance(document.getElementById('zero-headshot-modal')).show();
});
JS
);
