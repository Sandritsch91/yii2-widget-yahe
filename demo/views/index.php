<?php

/** @var yii\web\View $this */

use sandritsch91\yii2\yahe\Yahe;
use yii\base\DynamicModel;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$model = new DynamicModel([
    'body' => '<h2>Hello</h2><p>This is <strong>yahe</strong> inside a Yii2 form.</p>',
    'reply' => '',
]);
$model->addRule('body', 'safe');
$model->addRule('reply', 'required');
if ($model->load(Yii::$app->request->post())) {
    $model->validate();
}

$this->beginPage();
?>
<!doctype html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="utf-8">
    <title>yii2-widget-yahe demo</title>
    <?= Html::csrfMetaTags() ?>
    <?php $this->head() ?>
    <style>
        body { font: 15px system-ui, sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; }
        .row { margin-bottom: 1.25rem; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        .has-error .help-block { color: #b91c1c; }
        pre { background: #f3f4f6; padding: .75rem; white-space: pre-wrap; }
    </style>
</head>
<body>
<?php $this->beginBody() ?>
<h1>yii2-widget-yahe</h1>
<p>Language: <?= Html::encode(Yii::$app->language) ?> ·
    <a href="?lang=de-CH">de-CH</a> · <a href="?lang=en-US">en-US</a> · <a href="?lang=fr">fr</a> · <a href="?lang=ja">ja</a></p>

<?php if (Yii::$app->request->isPost): ?>
    <pre id="posted"><?= Html::encode(print_r(Yii::$app->request->post('DynamicModel'), true)) ?></pre>
<?php endif; ?>

<?php $form = ActiveForm::begin() ?>
<div class="row">
    <?= $form->field($model, 'body')->label('Content')->widget(Yahe::class, [
        'theme' => 'auto',
        'clientOptions' => ['heightMin' => 200],
        'clientEvents' => ['contentChanged' => 'function () { document.getElementById("log").textContent = this.html.get().length + " characters"; }'],
    ]) ?>
    <div id="log"></div>
</div>
<div class="row">
    <?= $form->field($model, 'reply')->label('Reply (required, small toolbar)')->widget(Yahe::class, [
        'clientOptions' => [
            'heightMin' => 120,
            'toolbarButtons' => [['bold', 'italic', 'underline'], ['formatUL', 'formatOL'], ['insertLink']],
        ],
    ]) ?>
</div>
<button type="submit">Submit</button>
<?php ActiveForm::end() ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
