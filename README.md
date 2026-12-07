# yii2-widget-yahe

Yii2 input widget for [yahe](https://github.com/Sandritsch91/yahe) (Yet Another HTML Editor), a dependency-free
WYSIWYG editor.

## Installation

```bash
composer require sandritsch91/yii2-widget-yahe
```

yahe is installed from npm through [asset-packagist](https://asset-packagist.org). If your application does not
use it yet, add the repository to its `composer.json`:

```json
"repositories": [
    {"type": "composer", "url": "https://asset-packagist.org"}
]
```

and the `@npm` alias to the application config:

```php
'aliases' => [
    '@npm' => '@vendor/npm-asset',
],
```

## Usage

```php
use sandritsch91\yii2\yahe\Yahe;

echo $form->field($model, 'body')->widget(Yahe::class, [
    'clientOptions' => ['heightMin' => 200],
]);

echo Yahe::widget(['name' => 'message', 'value' => '<p>Hello</p>']);
```

The widget renders a `<textarea>`. yahe hides it, builds the editor after it and keeps its value in sync, so the
form submits the HTML like any other field. `ActiveForm` client validation works as usual: yahe fires `input`
and `change` on the textarea, so an error clears once the user types and leaves the editor. With the Bootstrap 5
theme, `is-invalid` / `is-valid` on the textarea (as set by `yii\bootstrap5\ActiveForm`) show on the editor's
border.

In JavaScript, the editor of a textarea is `yahe.Yahe.getInstance(document.getElementById('...'))`.

### Properties

| Property | Default | Description |
|---|---|---|
| `language` | `null` (application language) | Language of the UI, passed to yahe as is; yahe falls back from `de-CH` to `de`, then English. |
| `theme` | `null` (light) | `light`, `dark` or `auto` (follows the operating system). |
| `imageUploadUrl` | `null` | Endpoint for images, a route for `Url::to()`. Without it, images are embedded as data URLs. |
| `fileUploadUrl` | `null` | Endpoint for file attachments. Without it, yahe does not offer to insert files. |
| `csrf` | `true` | Send the CSRF token with uploads. |
| `bootstrapTheme` | `false` | Load yahe's Bootstrap 5 theme. |
| `bootstrapAsset` | `null` | Bundle with Bootstrap's stylesheet, e.g. `yii\bootstrap5\BootstrapAsset`, so the theme loads after it. |
| `defaultClientOptions` | `[]` | Options for every editor of the application, see [Defaults](#defaults). |
| `clientOptions` | `[]` | [yahe options](https://github.com/Sandritsch91/yahe/blob/main/docs/options.md); they win over `defaultClientOptions`, the properties above win over them. |
| `clientEvents` | `[]` | Handlers for [yahe events](https://github.com/Sandritsch91/yahe/blob/main/docs/events.md); `this` is the editor. |

```php
echo $form->field($model, 'body')->widget(Yahe::class, [
    'imageUploadUrl' => ['/upload/image'],
    'bootstrapTheme' => true,
    'bootstrapAsset' => \yii\bootstrap5\BootstrapAsset::class,
    'clientOptions' => [
        'toolbarButtons' => [['bold', 'italic', 'underline'], ['formatUL', 'formatOL'], ['insertLink', 'insertImage']],
        'placeholderText' => 'Write a reply…',
    ],
    'clientEvents' => [
        'contentChanged' => 'function () { console.log(this.html.get()); }',
    ],
]);
```

### Defaults

Set options for every editor in the application config (`config/web.php`, or `common/config/main.php` in the
advanced template) through the DI container:

```php
'container' => [
    'definitions' => [
        sandritsch91\yii2\yahe\Yahe::class => [
            'defaultClientOptions' => [
                'heightMin' => 200,
                'toolbarSticky' => true,
                'toolbarButtons' => [['bold', 'italic', 'underline'], ['formatUL', 'formatOL'], ['insertLink', 'insertImage']],
            ],
            // widget properties can get defaults the same way
            'imageUploadUrl' => ['/upload/image'],
            'bootstrapTheme' => true,
        ],
    ],
],
```

The order, later ones win:

1. the application language
2. `defaultClientOptions`
3. `clientOptions`
4. the widget's properties (`language`, `theme`, `imageUploadUrl`, `fileUploadUrl`), if set

A property set in the container definition is a property too, so it also wins over `clientOptions`.

The options are combined with `ArrayHelper::merge()`: nested options are merged by key
(`events`, `imageUploadParams`, ...), and lists such as `toolbarButtons` are **appended to**. To replace a list of
the defaults in one widget, wrap it in `ReplaceArrayValue`:

```php
use yii\helpers\ReplaceArrayValue;

echo $form->field($model, 'reply')->widget(Yahe::class, [
    'clientOptions' => ['toolbarButtons' => new ReplaceArrayValue(['bold', 'italic', 'insertLink'])],
]);
```

`UnsetArrayValue` removes an option of the defaults.

### Uploads

yahe posts the file as `file` and expects `{"link": "<url>"}` in return:

```php
public function actionImage(): array
{
    Yii::$app->response->format = Response::FORMAT_JSON;
    $file = UploadedFile::getInstanceByName('file');
    // validate the file (type, size), then store it
    $name = Yii::$app->security->generateRandomString() . '.' . $file->extension;
    $file->saveAs(Yii::getAlias("@webroot/uploads/$name"));

    return ['link' => Yii::getAlias("@web/uploads/$name")];
}
```

### Translations and `yii asset/compress`

For languages other than English the widget adds `yahe-i18n.umd.js` (every bundled language, about 37 kB before gzip) to
`YaheAsset`. To have it in a compressed bundle, set `i18n` in the bundle config used for compressing:

```php
'bundles' => [
    sandritsch91\yii2\yahe\YaheAsset::class => ['i18n' => true],
],
```

## Security

yahe sanitizes HTML in the browser, but a client can submit anything. Filter the HTML on the server before
storing or showing it, e.g. with `yii\helpers\HtmlPurifier::process()`.

## Demo and tests

```bash
composer install
php -S localhost:8092 -t demo/web
vendor/bin/phpunit
```

## License

MIT
