<?php

namespace app\widgets;

use yii\base\Widget;
use yii\helpers\Html;

class PostButton extends Widget
{
  public $label;
  public $url;
  public $options = [];

  public function run()
  {
    return Html::beginForm($this->url)
      . Html::submitButton($this->label, $this->options)
      . Html::endForm();
  }
}
