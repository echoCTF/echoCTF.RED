<?php

use yii\widgets\DetailView;
?>
<h5>Target Properties</h5>
<?= DetailView::widget([
  'model' => $model,
  'attributes' => [
    'id',
    'fqdn',
    'ipoctet',
    'mac',
    'dns',
    'net',
    'server',
    'image',

    [
      'label' => 'Network',
      'attribute' => 'network.name'
    ],
    'parameters',
    [
      'label' => 'Examples',
      'format' => 'raw',
      'value' => function ($model) {
        $cmd = "docker run -itd \\\n--name %s \\\n--dns %s \\\n--hostname %s \\\n";
        $params = [$model->name, $model->dns, $model->fqdn];
        if ($model->ip !== null) {
          $cmd .= "--ip %s \\\n";
          $params[] = $model->ipoctet;
        }
        if ($model->mac !== null) {
          $cmd .= "--mac-address %s \\\n";
          $params[] = $model->mac;
        }
        $cmd .= "--network %s \\\n%s";
        $params[] = $model->net;
        $params[] = $model->image;
        return '<pre>' . vsprintf($cmd, $params) . '</pre>';
      }
    ],
  ],
]) ?>