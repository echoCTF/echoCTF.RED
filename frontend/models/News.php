<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "news".
 *
 * @property int $id
 * @property string|null $title
 * @property string|null $body
 * @property string|null $category
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $grouping Grouping (player.academic) that sees this entry, null for all
 */
class News extends \app\models\ActiveRecordReadOnly
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'news';
    }


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['created_at', 'updated_at'], 'safe'],
            [['grouping'], 'integer'],
            [['title', 'category'], 'string', 'max' => 255],
            [['body'], 'string'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'title' => Yii::t('app', 'Title'),
            'body' => Yii::t('app', 'Body'),
            'category' => Yii::t('app', 'Category'),
            'grouping' => Yii::t('app', 'Grouping'),
            'created_at' => Yii::t('app', 'Created At'),
            'updated_at' => Yii::t('app', 'Updated At'),
        ];
    }

    /**
     * Matches <discord what=channel id=123 title="Some title"> tags
     */
    const DISCORD_TAG = '~<discord((?:\s+\w+=(?:"[^"]*"|\'[^\']*\'|[^\s>"\'/]+))+)\s*/?>~i';

    /**
     * Replace the valid <discord ...> tags of $text with their (encoded) title.
     * Tags that are not valid (unsupported "what" or non numeric "id") are left untouched.
     */
    public static function publicBody($text)
    {
      return preg_replace_callback(self::DISCORD_TAG, function ($m) {
        preg_match_all('~(\w+)=(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\'/]+))~', $m[1], $pairs, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $attrs = [];
        foreach ($pairs as $p) {
          $attrs[strtolower($p[1])] = $p[2] ?? $p[3] ?? $p[4];
        }
        if (($attrs['what'] ?? '') !== 'channel' || !preg_match('~^\d+$~', $attrs['id'] ?? '')) {
          return $m[0];
        }
        return \yii\helpers\Html::encode($attrs['title'] ?? '');
      }, (string)$text);
    }

    /**
     * {@inheritdoc}
     * @return NewsQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new NewsQuery(get_called_class());
    }
}
