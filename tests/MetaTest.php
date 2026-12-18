<?php

namespace KFoobar\LaravelMeta\Tests;

use Illuminate\Support\HtmlString;
use KFoobar\LaravelMeta\Facades\Meta;
use KFoobar\LaravelMeta\MetaServiceProvider;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class MetaTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [MetaServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Meta' => Meta::class];
    }

    public function testMissingMetadataUsesTheFallback()
    {
        $this->assertFalse(Meta::has('title'));
        $this->assertFalse(Meta::has('description'));
        $this->assertFalse(Meta::has(''));
        $this->assertNull(Meta::getTitle());
        $this->assertNull(Meta::tag('description'));
        $this->assertSame('Fallback', Meta::getTitle('Fallback'));
        $this->assertSame('Fallback', Meta::getDescription('Fallback'));

        Meta::setTitle(' ');
        Meta::setDescription('');
        $this->assertFalse(Meta::has('title'));
        $this->assertFalse(Meta::has('description'));
        $this->assertSame('Fallback', Meta::get('title', 'Fallback'));
        $this->assertSame('Fallback', Meta::get('description', 'Fallback'));

        Meta::setTitle('Title');
        Meta::setDescription('Description');
        Meta::setTitle(null);
        Meta::setDescription(null);
        $this->assertFalse(Meta::has('title'));
        $this->assertFalse(Meta::has('description'));
        $this->assertNull(Meta::get('title'));
        $this->assertNull(Meta::get('description'));
    }

    public function testZeroIsAvailableToReadAndRender()
    {
        Meta::set('title', ' 0 ');

        $this->assertTrue(Meta::has('title'));
        $this->assertSame('0', Meta::getTitle('Fallback'));
        $this->assertSame("<title>0</title>\n", Meta::tag('title', 'Fallback'));

        foreach (['0', 0, 0.0] as $value) {
            Meta::set('description', $value);

            $this->assertTrue(Meta::has('description'));
            $this->assertSame($value, Meta::get('description', 'Fallback'));
            $this->assertSame("<meta name=\"description\" content=\"0\">\n", Meta::tag('description'));
        }
    }

    public function testGenericMetaTagsEscapeTheirNameAndValue()
    {
        Meta::setDescription('Å & Ä');
        Meta::set('custom" label="injected', '<em>"&\'</em>');

        $this->assertSame('Å & Ä', Meta::getDescription());
        $this->assertSame("<meta name=\"description\" content=\"Å &amp; Ä\">\n", Meta::tag('description'));
        $this->assertSame(
            '<meta name="custom&quot; label=&quot;injected" content="&lt;em&gt;&quot;&amp;&apos;&lt;/em&gt;">' . "\n",
            Meta::tag('custom" label="injected')
        );
    }

    #[DataProvider('specialTags')]
    public function testSpecialTagsEscapeTheirValue(string $key, string $value, string $expected)
    {
        $this->assertSame($expected . "\n", Meta::tag($key, $value));
    }

    public static function specialTags(): array
    {
        return [
            ['title', '</title><em>Example</em>', '<title>&lt;/title&gt;&lt;em&gt;Example&lt;/em&gt;</title>'],
            ['canonical', 'https://example.com/?a=1&b=">x', '<link rel="canonical" href="https://example.com/?a=1&amp;b=&quot;&gt;x">'],
            ['charset', 'utf-8" x="y', '<meta charset="utf-8&quot; x=&quot;y">'],
            ['content-type', 'text/html; charset="utf-8"', '<meta http-equiv="content-type" content="text/html; charset=&quot;utf-8&quot;">'],
            ['refresh', '5;url="https://example.com"', '<meta http-equiv="refresh" content="5;url=&quot;https://example.com&quot;">'],
        ];
    }

    public function testEntityEncodedValuesAndInternalNamesCanBeRendered()
    {
        foreach (['author', 'metas', '_constructor', ''] as $key) {
            Meta::set($key, 'Books &amp; Media &lt;old&gt;');
            $this->assertSame('<meta name="' . $key . '" content="Books &amp; Media &lt;old&gt;">' . "\n", Meta::tag($key));
        }
    }

    public function testInvalidUtf8IsReplacedDuringRendering()
    {
        $this->assertSame("<title>A\u{FFFD}B</title>\n", Meta::tag('title', "A\xFFB"));
    }

    public function testBladeDirectivesSetAndRenderMetadata()
    {
        $value = new HtmlString('<em>"&\'</em>');
        $escaped = '&lt;em&gt;&quot;&amp;&apos;&lt;/em&gt;';
        $html = view()->file(__DIR__ . '/fixtures/meta.blade.php', ['value' => $value])->render();

        $this->assertSame($value, Meta::getDescription());
        $this->assertSame(
            "<p data-value=\"$escaped\">$escaped</p>\n<meta name=\"description\" content=\"$escaped\">",
            trim($html)
        );
    }

    public function testTheFacadeAndContainerShareMetadataWithinTheLifecycle()
    {
        $this->app['session']->put('_token', 'csrf-token');
        Meta::setTitle('Title');

        $this->assertSame($this->app['meta'], Meta::getFacadeRoot());
        $this->assertSame($this->app['meta'], $this->app->make(\KFoobar\LaravelMeta\Meta::class));
        $this->assertSame('Title', $this->app['meta']->getTitle());
        $this->assertSame("<meta name=\"csrf-token\" content=\"csrf-token\">\n", Meta::tag('csrf-token'));
    }

    public function testMetadataAndCsrfTokenAreIsolatedBetweenLifecycles()
    {
        $this->app['session']->put('_token', 'first-token');
        $firstMeta = Meta::getFacadeRoot();
        Meta::setTitle('First title');
        Meta::setDescription('First description');
        $this->assertSame('first-token', Meta::get('csrf-token'));

        $this->app->instance('request', $this->app['request']->duplicate());
        $this->app['session']->put('_token', 'next-token');

        $this->assertNotSame($firstMeta, Meta::getFacadeRoot());
        $this->assertFalse(Meta::has('title'));
        $this->assertFalse(Meta::has('description'));
        $this->assertSame("<meta name=\"csrf-token\" content=\"next-token\">\n", Meta::tag('csrf-token'));
    }

    public function testContainerScopeResetReplacesTheFacadeRootWhenSupported()
    {
        $first = Meta::getFacadeRoot();
        Meta::setTitle('First');
        if (method_exists($this->app, 'forgetScopedInstances')) {
            $this->app->forgetScopedInstances();
        } else {
            $this->app->instance('request', \Illuminate\Http\Request::create('/next'));
        }

        $this->assertNotSame($first, Meta::getFacadeRoot());
        $this->assertFalse(Meta::has('title'));
    }

    public function testCsrfFollowsTheSessionUntilExplicitlyOverridden()
    {
        $this->app['session']->put('_token', 'initial');
        $this->assertSame('initial', Meta::get('csrf-token'));
        $this->app['session']->put('_token', 'rotated');
        $this->assertSame('rotated', Meta::get('csrf-token'));
        Meta::set('csrf-token', null);
        $this->assertFalse(Meta::has('csrf-token'));
    }
}
