<?php

namespace app\modules\moderation\models;

use yii\data\ActiveDataProvider;

/**
 * Search model for the ignore list grid.
 */
class AuditTargetIgnoreSearch extends AuditTargetIgnore
{
  public $target_name;

  public function rules()
  {
    return [
      [['id', 'target_id', 'uid'], 'integer'],
      [['tree', 'regex'], 'boolean'],
      [['command', 'target_name', 'description', 'exe'], 'safe'],
    ];
  }

  public function scenarios()
  {
    return \yii\base\Model::scenarios();
  }

  public function search($params)
  {
    $query = AuditTargetIgnore::find()->alias('i')->joinWith(['target t']);
    $dataProvider = new ActiveDataProvider([
      'query' => $query,
      'sort' => [
        'defaultOrder' => ['id' => SORT_DESC],
        'attributes' => [
          'id',
          'command',
          'description',
          'exe',
          'uid',
          'tree',
          'regex',
          'target_name' => ['asc' => ['t.name' => SORT_ASC], 'desc' => ['t.name' => SORT_DESC]],
        ],
      ],
    ]);
    $this->load($params);
    if (!$this->validate()) {
      $query->where('0=1');
      return $dataProvider;
    }
    $query->andFilterWhere(['i.id' => $this->id, 'i.target_id' => $this->target_id, 'i.uid' => $this->uid, 'i.tree' => $this->tree, 'i.regex' => $this->regex]);
    $query->andFilterWhere(['like', 'i.command', $this->command]);
    $query->andFilterWhere(['like', 'i.description', $this->description]);
    $query->andFilterWhere(['like', 'i.exe', $this->exe]);
    $query->andFilterWhere(['like', 't.name', $this->target_name]);
    return $dataProvider;
  }
}
