<?php

namespace sandritsch91\yii2\yahe;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\JsExpression;
use yii\web\View;
use yii\widgets\InputWidget;

/**
 * Yahe renders a WYSIWYG HTML editor based on [yahe](https://github.com/Sandritsch91/yahe).
 *
 * ```php
 * echo $form->field($model, 'body')->widget(Yahe::class);
 *
 * echo Yahe::widget([
 *     'name' => 'message',
 *     'imageUploadUrl' => ['/upload/image'],
 *     'clientOptions' => ['heightMin' => 200, 'toolbarButtons' => ['bold', 'italic', '|', 'insertLink']],
 *     'clientEvents' => ['contentChanged' => 'function () { console.log(this.html.get()); }'],
 * ]);
 * ```
 *
 * The widget renders a `<textarea>`; yahe hides it, builds the editor after it and keeps its value in sync, so
 * the form submits the HTML as usual. The editor instance of a textarea is `yahe.Yahe.getInstance(textarea)`.
 *
 * yahe sanitizes the HTML in the browser only. Filter the submitted HTML on the server as well, e.g. with
 * [[\yii\helpers\HtmlPurifier]].
 */
class Yahe extends InputWidget
{
    /**
     * Languages bundled with yahe in `yahe-i18n.umd.js`. English is built in.
     */
    public const LANGUAGES = ['de', 'es', 'fr', 'it', 'ja', 'nl', 'pl', 'pt', 'zh'];

    /**
     * @var string|null the language of the editor's UI, e.g. `de-CH`. Only the language without region is used
     * (`de`); languages yahe does not bundle give English. Defaults to the application language.
     * A `language` in [[clientOptions]] wins over it.
     */
    public ?string $language = null;
    /**
     * @var string|null colour mode: `light`, `dark` or `auto` (follows the operating system).
     * `null` keeps yahe's default (light). With [[bootstrapTheme]], use Bootstrap's `data-bs-theme` instead.
     */
    public ?string $theme = null;
    /**
     * @var bool whether to load yahe's Bootstrap 5 theme. Bootstrap's stylesheet must be registered before,
     * see [[bootstrapAsset]].
     */
    public bool $bootstrapTheme = false;
    /**
     * @var string|null the asset bundle that loads Bootstrap's stylesheet, e.g. `yii\bootstrap5\BootstrapAsset`.
     * With [[bootstrapTheme]], yahe's theme depends on it, so it loads after Bootstrap even when the widget
     * renders before the layout registers Bootstrap. `null` adds no dependency.
     */
    public ?string $bootstrapAsset = null;
    /**
     * @var array|string|null the endpoint for image uploads, a route for [[Url::to()]] (`['upload/image']`).
     * It must answer `{"link": "<url>"}`. Without it, yahe embeds images as data URLs.
     * Sets the `imageUploadURL` option; the CSRF token is sent along, see [[csrf]].
     */
    public array|string|null $imageUploadUrl = null;
    /**
     * @var array|string|null the endpoint for file attachments, like [[imageUploadUrl]]. Sets `fileUploadURL`;
     * without it, yahe does not offer to insert files.
     */
    public array|string|null $fileUploadUrl = null;
    /**
     * @var bool whether uploads send the request's CSRF token (as a form field) when CSRF validation is on.
     * A token set in `imageUploadParams` or `fileUploadParams` is kept.
     */
    public bool $csrf = true;
    /**
     * @var array options for yahe, see https://github.com/Sandritsch91/yahe/blob/main/docs/options.md.
     * Use [[JsExpression]] for callbacks.
     */
    public array $clientOptions = [];
    /**
     * @var array<string, string|JsExpression> handlers for yahe's events, e.g.
     * `['contentChanged' => 'function () { console.log(this.html.get()); }']`; `this` is the editor.
     * See https://github.com/Sandritsch91/yahe/blob/main/docs/events.md. They are added to the `events` option.
     * The textarea also gets DOM `input` and `change` events while the user edits.
     */
    public array $clientEvents = [];

    /**
     * {@inheritdoc}
     */
    public function init(): void
    {
        parent::init();

        $this->language ??= Yii::$app->language;
    }

    /**
     * {@inheritdoc}
     */
    public function run(): string
    {
        $this->registerClientScript($this->options['id'], $this->getClientOptions());

        return $this->hasModel()
            ? Html::activeTextarea($this->model, $this->attribute, $this->options)
            : Html::textarea($this->name, (string)$this->value, $this->options);
    }

    /**
     * Returns the yahe language code for a language, or `null` for English and unknown languages.
     *
     * @param string $language e.g. `de-CH`, `pt_BR` or `zh-Hant-TW`
     */
    public static function resolveLanguage(string $language): ?string
    {
        $code = strtolower(preg_split('/[-_]/', $language)[0]);

        return in_array($code, self::LANGUAGES, true) ? $code : null;
    }

    /**
     * Returns the options passed to yahe: those set through the widget's properties merged with
     * [[clientOptions]], plus [[clientEvents]] and the CSRF token for uploads.
     */
    public function getClientOptions(): array
    {
        $options = [];
        $language = static::resolveLanguage($this->language);
        if ($language !== null) {
            $options['language'] = $language;
        }
        if ($this->theme !== null) {
            $options['theme'] = $this->theme;
        }
        if ($this->imageUploadUrl !== null) {
            $options['imageUploadURL'] = Url::to($this->imageUploadUrl);
        }
        if ($this->fileUploadUrl !== null) {
            $options['fileUploadURL'] = Url::to($this->fileUploadUrl);
        }
        $options = ArrayHelper::merge($options, $this->clientOptions);

        foreach ($this->clientEvents as $event => $handler) {
            $options['events'][$event] = $handler instanceof JsExpression ? $handler : new JsExpression($handler);
        }

        if ($this->csrf) {
            $request = Yii::$app->getRequest();
            if ($request instanceof \yii\web\Request && $request->enableCsrfValidation) {
                foreach (['image', 'file'] as $type) {
                    if (!empty($options["{$type}UploadURL"])) {
                        $options["{$type}UploadParams"][$request->csrfParam] ??= $request->getCsrfToken();
                    }
                }
            }
        }

        return $options;
    }

    /**
     * Registers the assets and the script that creates the editor.
     *
     * @param string $id the id of the textarea
     */
    protected function registerClientScript(string $id, array $clientOptions): void
    {
        $view = $this->getView();
        $bundle = YaheAsset::register($view);
        if ($this->bootstrapTheme) {
            if ($this->bootstrapAsset !== null) {
                $theme = $view->getAssetManager()->getBundle(YaheBootstrap5Asset::class);
                if (!in_array($this->bootstrapAsset, $theme->depends, true)) {
                    $theme->depends[] = $this->bootstrapAsset;
                }
            }
            YaheBootstrap5Asset::register($view);
        }
        $language = $clientOptions['language'] ?? null;
        if ($language !== null && $language !== 'en') {
            $bundle->addI18n();
        }

        // an empty array would be encoded as `[]`, yahe expects an object
        $options = $clientOptions === [] ? '{}' : Json::htmlEncode($clientOptions);
        $js = [
            'var el = document.getElementById(' . Json::htmlEncode($id) . ');',
            'if (!el || !window.yahe) { return; }',
            "new window.yahe.Yahe(el, $options);",
        ];

        // POS_END: runs after the asset files and the markup, without requiring jQuery like POS_READY does
        $view->registerJs("(function () {\n    " . implode("\n    ", $js) . "\n})();", View::POS_END);
    }
}
