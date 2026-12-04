<?php

namespace sandritsch91\yii2\yahe\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use sandritsch91\yii2\yahe\Yahe;
use sandritsch91\yii2\yahe\YaheAsset;
use sandritsch91\yii2\yahe\YaheBootstrap5Asset;
use Yii;
use yii\base\DynamicModel;
use yii\helpers\ReplaceArrayValue;
use yii\helpers\UnsetArrayValue;
use yii\web\JsExpression;
use yii\web\View;

class YaheTest extends TestCase
{
    #[DataProvider('languageProvider')]
    public function testResolveLanguage(string $language, ?string $expected): void
    {
        $this->assertSame($expected, Yahe::resolveLanguage($language));
    }

    public static function languageProvider(): array
    {
        return [
            ['de', 'de'],
            ['de-CH', 'de'],
            ['de_ch', 'de'],
            ['DE', 'de'],
            ['pt-BR', 'pt'],
            ['zh-Hant-TW', 'zh'],
            ['en', null],
            ['en-US', null],
            ['xx', null],
        ];
    }

    public function testBundledFilesExist(): void
    {
        $dist = Yii::getAlias('@npm/sandritsch91--yahe/dist');
        foreach (['yahe.umd.js', 'yahe-i18n.umd.js', 'yahe.css', 'themes/bootstrap5.css'] as $file) {
            $this->assertFileExists("$dist/$file");
        }
        $i18n = file_get_contents("$dist/yahe-i18n.umd.js");
        foreach (Yahe::LANGUAGES as $code) {
            $this->assertStringContainsString("$code:{code:`$code`", $i18n, "$code is bundled");
        }
    }

    public function testRendersTextareaForModel(): void
    {
        $model = new DynamicModel(['body' => '<p>Hello & bye</p>']);
        $html = Yahe::widget(['model' => $model, 'attribute' => 'body', 'options' => ['id' => 'body', 'rows' => 5]]);

        $this->assertSame('<textarea id="body" name="DynamicModel[body]" rows="5">&lt;p&gt;Hello &amp; bye&lt;/p&gt;</textarea>', $html);
        $js = $this->getJs();
        $this->assertStringContainsString('document.getElementById("body")', $js);
        $this->assertStringContainsString('new window.yahe.Yahe(el, {"language":"de"});', $js);
    }

    public function testRendersTextareaForName(): void
    {
        $html = Yahe::widget(['name' => 'message', 'value' => '<p>x</p>', 'id' => 'msg']);

        $this->assertSame('<textarea id="msg" name="message">&lt;p&gt;x&lt;/p&gt;</textarea>', $html);
    }

    public function testEnglishLoadsNoTranslations(): void
    {
        Yii::$app->language = 'en-US';
        Yahe::widget(['name' => 'message', 'id' => 'msg']);

        $this->assertStringContainsString('new window.yahe.Yahe(el, {});', $this->getJs());
        $this->assertSame(['yahe.umd.js'], $this->getBundle(YaheAsset::class)->js);
    }

    public function testOtherLanguagesLoadTranslations(): void
    {
        Yahe::widget(['name' => 'message', 'language' => 'fr-CH']);

        $this->assertStringContainsString('{"language":"fr"}', $this->getJs());
        $this->assertSame(['yahe.umd.js', 'yahe-i18n.umd.js'], $this->getBundle(YaheAsset::class)->js);
    }

    public function testClientOptionsWin(): void
    {
        Yahe::widget([
            'name' => 'message',
            'theme' => 'auto',
            'clientOptions' => ['language' => 'it', 'heightMin' => 200, 'theme' => 'dark'],
        ]);

        $this->assertStringContainsString('{"language":"it","theme":"dark","heightMin":200}', $this->getJs());
    }

    public function testDefaultClientOptionsFromTheContainer(): void
    {
        $this->mockApplication(['container' => ['definitions' => [Yahe::class => ['defaultClientOptions' => [
            'heightMin' => 300,
            'theme' => 'dark',
            'toolbarButtons' => ['bold', 'italic', 'underline'],
            'pluginsDisabled' => ['video'],
            'heightMax' => 600,
            'imageUploadParams' => ['a' => '1'],
            'events' => ['focus' => new JsExpression('function () { f(); }')],
        ]]]]]);
        Yahe::widget([
            'name' => 'message',
            'theme' => 'light',
            'clientOptions' => [
                'heightMin' => 100,
                'toolbarButtons' => new ReplaceArrayValue(['bold']),
                'pluginsDisabled' => ['autosave'],
                'heightMax' => new UnsetArrayValue(),
                'imageUploadParams' => ['b' => '2'],
            ],
            'clientEvents' => ['blur' => 'function () { b(); }'],
        ]);

        $this->assertStringContainsString(
            '{"heightMin":100,"theme":"light","toolbarButtons":["bold"],"pluginsDisabled":["video","autosave"],'
            . '"imageUploadParams":{"a":"1","b":"2"},'
            . '"events":{"focus":function () { f(); },"blur":function () { b(); }},"language":"de"}',
            $this->getJs()
        );
    }

    public function testDefaultClientOptionsLanguage(): void
    {
        $config = ['container' => ['definitions' => [Yahe::class => ['defaultClientOptions' => ['language' => 'fr-CH']]]]];

        // wins over the application language (de-CH)
        $this->mockApplication($config);
        Yahe::widget(['name' => 'a']);
        $this->assertSame(['language' => 'fr'], $this->getOptions());
        $this->assertContains('yahe-i18n.umd.js', $this->getBundle(YaheAsset::class)->js);

        // the widget's own language wins over it, English included
        $this->mockApplication($config);
        Yahe::widget(['name' => 'b', 'language' => 'it']);
        $this->assertSame(['language' => 'it'], $this->getOptions());

        $this->mockApplication($config);
        Yahe::widget(['name' => 'c', 'language' => 'en-US']);
        $this->assertSame('{}', $this->getOptionsJson());
        $this->assertSame(['yahe.umd.js'], $this->getBundle(YaheAsset::class)->js);
    }

    public function testCustomLanguageIsKept(): void
    {
        Yahe::widget(['name' => 'a', 'clientOptions' => ['language' => 'sv']]);

        $this->assertSame(['language' => 'sv'], $this->getOptions());
        $this->assertSame(['yahe.umd.js'], $this->getBundle(YaheAsset::class)->js);
    }

    public function testClientEventsAreMergedIntoEvents(): void
    {
        Yahe::widget([
            'name' => 'message',
            'language' => 'en',
            'clientOptions' => ['events' => ['focus' => new JsExpression('function () { f(); }')]],
            'clientEvents' => [
                'contentChanged' => 'function () { c(); }',
                'blur' => new JsExpression('function () { b(); }'),
            ],
        ]);

        $this->assertStringContainsString(
            '{"events":{"focus":function () { f(); },"contentChanged":function () { c(); },"blur":function () { b(); }}}',
            $this->getJs()
        );
    }

    public function testUploadUrlsSendTheCsrfToken(): void
    {
        $request = Yii::$app->request;
        Yahe::widget([
            'name' => 'message',
            'language' => 'en',
            'imageUploadUrl' => ['/upload/image'],
            'clientOptions' => ['fileUploadURL' => '/files', 'fileUploadParams' => [$request->csrfParam => 'mine', 'a' => 'b']],
        ]);

        $options = $this->getOptions();
        $this->assertSame('/index.php?r=upload%2Fimage', $options['imageUploadURL']);
        $this->assertSame([$request->csrfParam => $request->getCsrfToken()], $options['imageUploadParams']);
        $this->assertSame([$request->csrfParam => 'mine', 'a' => 'b'], $options['fileUploadParams']);
    }

    public function testNoCsrfTokenWithoutUploadsOrWhenDisabled(): void
    {
        Yahe::widget(['name' => 'a', 'language' => 'en']);
        $this->assertSame('{}', $this->getOptionsJson());

        $this->mockApplication();
        Yahe::widget(['name' => 'b', 'language' => 'en', 'imageUploadUrl' => '/img', 'csrf' => false]);
        $this->assertSame(['imageUploadURL' => '/img'], $this->getOptions());

        $this->mockApplication(['components' => ['request' => ['enableCsrfValidation' => false]]]);
        Yahe::widget(['name' => 'c', 'language' => 'en', 'fileUploadUrl' => '/file']);
        $this->assertSame(['fileUploadURL' => '/file'], $this->getOptions());
    }

    public function testBootstrapTheme(): void
    {
        Yahe::widget(['name' => 'message', 'bootstrapTheme' => true, 'bootstrapAsset' => FakeBootstrapAsset::class]);

        $bundle = $this->getBundle(YaheBootstrap5Asset::class);
        $this->assertSame([YaheAsset::class, FakeBootstrapAsset::class], $bundle->depends);

        // Bootstrap's stylesheet comes before the theme
        ob_start();
        Yii::$app->view->endBody(); // registers the files of the bundles
        ob_end_clean();
        $css = array_keys(Yii::$app->view->cssFiles);
        $this->assertLessThan(
            array_search(current(preg_grep('/bootstrap5\.css/', $css)), $css, true),
            array_search(current(preg_grep('/fake-bootstrap\.css/', $css)), $css, true),
        );
    }

    public function testCompressedBundleKeepsItsFiles(): void
    {
        $this->mockApplication(['components' => ['assetManager' => ['bundles' => [
            YaheAsset::class => ['js' => ['all.js'], 'css' => []],
        ]]]]);
        Yahe::widget(['name' => 'message']);

        $this->assertSame(['all.js'], $this->getBundle(YaheAsset::class)->js);
    }

    public function testI18nAlwaysIncluded(): void
    {
        $this->mockApplication(['language' => 'en', 'components' => ['assetManager' => ['bundles' => [
            YaheAsset::class => ['i18n' => true],
        ]]]]);
        Yahe::widget(['name' => 'message']);

        $this->assertSame(['yahe.umd.js', 'yahe-i18n.umd.js'], $this->getBundle(YaheAsset::class)->js);
    }

    private function getJs(): string
    {
        return implode("\n", Yii::$app->view->js[View::POS_END] ?? []);
    }

    private function getOptionsJson(): string
    {
        $this->assertMatchesRegularExpression('/new window\.yahe\.Yahe\(el, (.*)\);/', $this->getJs());
        preg_match('/new window\.yahe\.Yahe\(el, (.*)\);/', $this->getJs(), $m);

        return $m[1];
    }

    private function getOptions(): array
    {
        return json_decode($this->getOptionsJson(), true);
    }

    private function getBundle(string $class): \yii\web\AssetBundle
    {
        return Yii::$app->view->assetBundles[$class];
    }
}
