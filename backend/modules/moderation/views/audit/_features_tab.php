<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
?>
<div class="pt-3">
<?php if ($model->featureData) : ?>
  <pre><code id="audit-features-json" class="language-json"><?= Html::encode(json_encode($model->featureData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></code></pre>
  <?php
  // highlight.js is on every page (layouts/main.php); this tab is loaded after highlightAll() ran
  $this->registerJs("if (typeof hljs !== 'undefined') { hljs.highlightElement(document.getElementById('audit-features-json')); }");
  ?>
<?php else : ?>
  <p class="text-muted">Not analyzed yet.</p>
<?php endif; ?>
</div>
