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
    $news = Yii::$app->db->cache(function () {
      return News::find()
        ->where(['like', 'category', 'new-target.svg'])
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
    return Html::tag(
      'div',
      Html::button('<span aria-hidden="true">&times;</span>', ['class' => 'close', 'data-dismiss' => 'alert', 'aria-label' => 'Close'])
        . '<b>' . Html::encode($news->title) . '</b> ' . Yii::$app->formatter->asMarkdown($news->body),
      ['id' => $key, 'class' => 'alert alert-info alert-dismissible fade show', 'role' => 'alert']
    );
  }
}
