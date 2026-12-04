<?php

namespace sandritsch91\yii2\yahe;

use yii\web\AssetBundle;

/**
 * Registers the yahe UMD build (`window.yahe`) and its stylesheet.
 *
 * The translations are one file (`yahe-i18n.umd.js`, every bundled language). The widget adds it with
 * [[addI18n()]] when the editor is not in English, so English pages do not download it.
 */
class YaheAsset extends AssetBundle
{
    /**
     * {@inheritdoc}
     */
    public $sourcePath = '@npm/sandritsch91--yahe/dist';

    /**
     * {@inheritdoc}
     */
    public $js = [
        'yahe.umd.js',
    ];

    /**
     * {@inheritdoc}
     */
    public $css = [
        'yahe.css',
    ];

    /**
     * @var bool whether the translations are always part of this bundle.
     *
     * Set it for `yii asset/compress`, so the translations end up in the compressed file:
     *
     * ```php
     * 'assetManager' => [
     *     'bundles' => [
     *         sandritsch91\yii2\yahe\YaheAsset::class => ['i18n' => true],
     *     ],
     * ],
     * ```
     */
    public bool $i18n = false;

    /**
     * {@inheritdoc}
     */
    public function init(): void
    {
        parent::init();

        if ($this->i18n) {
            $this->addI18n();
        }
    }

    /**
     * Adds `yahe-i18n.umd.js`, which registers every bundled language on `yahe.Yahe` once loaded.
     *
     * Does nothing when the bundle no longer contains `yahe.umd.js`, e.g. after `yii asset/compress` replaced it
     * with a combined file: the translations are then expected in that file (see [[i18n]]).
     */
    public function addI18n(): static
    {
        if (in_array('yahe.umd.js', $this->js, true) && !in_array('yahe-i18n.umd.js', $this->js, true)) {
            $this->js[] = 'yahe-i18n.umd.js';
        }

        return $this;
    }
}
