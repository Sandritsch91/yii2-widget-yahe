<?php

namespace sandritsch91\yii2\yahe;

use yii\web\AssetBundle;

/**
 * The bundled Bootstrap 5 theme of yahe.
 *
 * It takes colours, radii and focus rings from Bootstrap's CSS variables, so it follows a custom Bootstrap build
 * and `data-bs-theme="dark"`, and it shows `.is-invalid` / `.is-valid` of the textarea on the editor. It must
 * load after Bootstrap's stylesheet: Bootstrap itself is not registered here, see [[Yahe::$bootstrapAsset]].
 */
class YaheBootstrap5Asset extends AssetBundle
{
    /**
     * {@inheritdoc}
     */
    public $sourcePath = '@npm/sandritsch91--yahe/dist/themes';

    /**
     * {@inheritdoc}
     */
    public $css = [
        'bootstrap5.css',
    ];

    /**
     * {@inheritdoc}
     */
    public $depends = [
        YaheAsset::class,
    ];
}
