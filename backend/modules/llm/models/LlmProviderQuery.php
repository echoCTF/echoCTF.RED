<?php

namespace app\modules\llm\models;

/**
 * This is the ActiveQuery class for [[LlmProvider]].
 *
 * @see LlmProvider
 */
class LlmProviderQuery extends \yii\db\ActiveQuery
{
    public function enabled()
    {
        return $this->andWhere(['enabled' => 1]);
    }

    /**
     * {@inheritdoc}
     * @return LlmProvider[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return LlmProvider|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
