<?php

namespace app\modules\llm;

use Yii;
use yii\web\ForbiddenHttpException;

/**
 * llm module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\llm\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // custom initialization code goes here
    }

    /**
     * Nothing of the module can be used while `module_llm_enabled` is off.
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (Yii::$app->sys->module_llm_enabled !== true) {
            throw new ForbiddenHttpException(Yii::t('app', 'The LLM module is disabled.'));
        }
        return parent::beforeAction($action);
    }
}
