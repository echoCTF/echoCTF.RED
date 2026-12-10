<?php

/* @var $this yii\web\View */
/* @var $story array|null the JSON of ctf-audit tools/story.py, decoded */
?>
<div class="pt-3">
  <?php if ($story) : ?>
    <?= $this->render('_story', ['story' => $story]) ?>
  <?php else : ?>
    <p class="text-muted">No story yet, it is written by <code>audit/import</code>.</p>
  <?php endif; ?>
</div>
