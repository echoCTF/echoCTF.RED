<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
?>
<?php
$features = $model->featureData;
// a time and a place per pasted write and the times the tabs count from, only used to show the evidence, and the rows of the scripts in the Commands tab
unset($features['tty']['paste_times'], $features['tty']['paste_places'], $features['first_exec'], $features['first_record'], $features['exec']['script_rows']);
?>
<div class="pt-3">
<?php if ($features) : ?>
  <pre><code id="audit-features-json" class="language-json"><?= Html::encode(json_encode($features, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></code></pre>
  <?php
  // highlight.js is on every page (layouts/main.php); this tab is loaded after highlightAll() ran
  $this->registerJs("if (typeof hljs !== 'undefined') { hljs.highlightElement(document.getElementById('audit-features-json')); }");
  ?>
<?php else : ?>
  <p class="text-muted">Not analyzed yet.</p>
<?php endif; ?>
</div>
