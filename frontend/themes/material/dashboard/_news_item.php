<?php
use yii\helpers\HtmlPurifier;
use yii\helpers\Html;
list($teaser) = explode("<!--TEASER-->", $model->body);
?>
<div class="news-item">
    <?php if (trim((string) $model->category) !== ''): ?>
    <div class="news-icon"><?=$model->category;?></div>
    <?php endif;?>
    <div class="news-content">
        <h4 class="text-warning"><?= HtmlPurifier::process($model->title) ?> <span class="news-date">&middot; <?= Yii::$app->formatter->asDate($model->created_at)?></span></h4>
        <?= Yii::$app->formatter->asMarkdown(\app\models\News::publicBody($full ? $model->body : $teaser)) ?>
        <?php if(!$full && $teaser!==$model->body):?>
        <p><?= Html::a("Read more...",['dashboard/news','id'=>$model->id]);?></p>
        <?php endif;?>
    </div>
</div>
