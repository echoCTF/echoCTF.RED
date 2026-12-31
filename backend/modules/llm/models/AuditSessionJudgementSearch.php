<?php

namespace app\modules\llm\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\modules\llm\models\AuditSessionJudgement;

/**
 * AuditSessionJudgementSearch represents the model behind the search form of `app\modules\llm\models\AuditSessionJudgement`.
 */
class AuditSessionJudgementSearch extends AuditSessionJudgement
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'audit_session_id', 'audit_pair_id'], 'integer'],
            [['provider_name', 'model', 'verdict', 'reasoning', 'error', 'duration', 'created_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = AuditSessionJudgement::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'audit_session_id' => $this->audit_session_id,
            'audit_pair_id' => $this->audit_pair_id,
        ]);

        // the ones with no answer have no verdict
        if ($this->verdict === 'failed') {
            $query->andWhere(['verdict' => null]);
        } else {
            $query->andFilterWhere(['verdict' => $this->verdict]);
        }

        $query->andFilterWhere(['like', 'provider_name', $this->provider_name])
            ->andFilterWhere(['like', 'model', $this->model])
            ->andFilterWhere(['like', 'reasoning', $this->reasoning])
            ->andFilterWhere(['like', 'error', $this->error])
            ->andFilterWhere(['like', 'created_at', $this->created_at]);

        $query->andFilterCompare('duration', $this->duration);

        return $dataProvider;
    }
}
