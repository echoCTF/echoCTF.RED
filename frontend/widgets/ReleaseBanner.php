<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\db\Expression;
use yii\helpers\Html;
use yii\helpers\Json;
use app\models\News;

/**
 * Banner with the latest "new target" news of the last 3 days. A player can
 * close it, and it stays closed for that news entry.
 */
class ReleaseBanner extends Widget
{
  public function run()
  {
    if (Yii::$app->user->isGuest || Yii::$app->sys->disable_release_announcements) {
      return '';
    }
    $grouping = Yii::$app->user->identity->academic;
    $news = Yii::$app->db->cache(function () use ($grouping) {
      return News::find()
        ->forGrouping($grouping)
        ->andWhere(['like', 'category', 'new-target.svg'])
        ->andWhere(['>', 'created_at', new Expression('NOW() - INTERVAL 3 DAY')])
        ->orderBy(['id' => SORT_DESC])
        ->one();
    }, 60);
    if ($news === null) {
      return '';
    }
    $key = 'release-banner-' . intval($news->id);
    $id = Json::htmlEncode($key);
    $this->view->registerJs(
      'var b=document.getElementById(' . $id . ');if(b){try{if(localStorage.getItem(' . $id . ')){b.remove();}else{b.querySelector(".close").addEventListener("click",function(){try{localStorage.setItem(' . $id . ',"1");}catch(e){}});}}catch(e){}}',
      \yii\web\View::POS_READY,
      $key
    );
    $this->view->registerCss(
      '.release-banner{display:flex;align-items:center;margin:0 0 20px;padding:18px 50px 18px 20px;border:0;border-radius:6px;color:#fff;background:linear-gradient(60deg,#ab47bc,#8e24aa);box-shadow:0 4px 20px 0 rgba(0,0,0,.14),0 7px 10px -5px rgba(156,39,176,.4)}'
      . '.release-banner .release-banner-icon{flex:0 0 56px;height:56px;margin-right:18px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center}'
      . '.release-banner .release-banner-icon .material-icons{font-size:32px;color:#fff}'
      . '.release-banner .release-banner-title{margin:0 0 4px;font-weight:500;color:#fff}'
      . '.release-banner .release-banner-text,.release-banner .release-banner-text p{margin:0;color:#fff}'
      . '.release-banner .close{position:absolute;top:10px;right:14px;color:#fff;opacity:.8}',
      [],
      'release-banner-css'
    );
    return Html::tag(
      'div',
      Html::tag(
        'div',
        Html::tag(
          'div',
          Html::button('<span aria-hidden="true">&times;</span>', ['class' => 'close', 'data-dismiss' => 'alert', 'aria-label' => 'Close'])
            . '<div class="release-banner-icon"><i class="material-icons">new_releases</i></div>'
            . '<div><h4 class="release-banner-title">' . Html::encode($news->title) . '</h4>'
            . '<div class="release-banner-text">' . Yii::$app->formatter->asMarkdown(News::publicBody($news->body)) . '</div></div>',
          ['class' => 'release-banner alert alert-dismissible fade show', 'role' => 'alert']
        ),
        ['class' => 'col-lg-8 col-md-10']
      ),
      ['id' => $key, 'class' => 'row justify-content-center']
    )
    // Remove a closed banner as soon as it is parsed, so it never shows before the page is ready
    . Html::script('try{if(localStorage.getItem(' . $id . ')){document.getElementById(' . $id . ').remove();}}catch(e){}');
  }
}
