<?php

namespace app\modules\llm\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\modules\llm\models\LlmProvider;

/**
 * LlmProviderSearch represents the model behind the search form of `app\modules\llm\models\LlmProvider`.
 */
class LlmProviderSearch extends LlmProvider
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'context_tokens', 'max_output_tokens', 'timeout', 'disable_thinking', 'enabled'], 'integer'],
            [['name', 'type', 'base_url', 'model', 'parameters', 'prompt'], 'safe'],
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
        $query = LlmProvider::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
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
            'type' => $this->type,
            'context_tokens' => $this->context_tokens,
            'max_output_tokens' => $this->max_output_tokens,
            'timeout' => $this->timeout,
            'disable_thinking' => $this->disable_thinking,
            'enabled' => $this->enabled,
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'base_url', $this->base_url])
            ->andFilterWhere(['like', 'model', $this->model])
            ->andFilterWhere(['like', 'parameters', $this->parameters])
            ->andFilterWhere(['like', 'prompt', $this->prompt]);

        return $dataProvider;
    }
}
