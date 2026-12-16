<?php

namespace app\models;

/**
 * This is the ActiveQuery class for [[News]].
 *
 * @see News
 */
class NewsQuery extends \yii\db\ActiveQuery
{
    /*public function active()
    {
        return $this->andWhere('[[status]]=1');
    }*/

    /**
     * Entries visible to all and the ones of the given grouping
     *
     * @param int $grouping the player.academic of the viewer
     * @return $this
     */
    public function forGrouping($grouping)
    {
        return $this->andWhere(['or', ['grouping' => null], ['grouping' => (int) $grouping]]);
    }

    /**
     * {@inheritdoc}
     * @return News[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return News|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
