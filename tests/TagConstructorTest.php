<?php

namespace KFoobar\LaravelMeta\Tests;

use KFoobar\LaravelMeta\TagConstructor;
use KFoobar\LaravelMeta\TagContructor;
use PHPUnit\Framework\TestCase;

class TagConstructorTest extends TestCase
{
    public function test_the_legacy_class_name_remains_available(): void
    {
        $constructor = new TagContructor();
        $this->assertInstanceOf(TagConstructor::class, $constructor);
        $this->assertSame("<title>Legacy</title>\n", $constructor->getTag('title', 'Legacy'));
    }

    public function test_generic_keys_render_meta_tags(): void
    {
        $constructor = new TagConstructor();

        foreach (['description', 'keywords', 'robots', 'author', 'csrf-token', 'meta', 'tag', ''] as $key) {
            $this->assertSame('<meta name="'.$key.'" content="value">'."\n", $constructor->getTag($key, 'value'));
        }
    }

    public function test_special_tags_preserve_their_markup(): void
    {
        $constructor = new TagConstructor();
        $tags = [
            'title' => '<title>value</title>',
            'canonical' => '<link rel="canonical" href="value">',
            'charset' => '<meta charset="value">',
            'content-type' => '<meta http-equiv="content-type" content="value">',
            'refresh' => '<meta http-equiv="refresh" content="value">',
        ];

        foreach ($tags as $key => $expected) {
            $this->assertSame($expected."\n", $constructor->getTag($key, 'value'));
        }
    }

    public function test_every_rendering_path_escapes_html(): void
    {
        $constructor = new TagConstructor();
        $payload = '\'"><em>sample</em>&';
        $escaped = '&apos;&quot;&gt;&lt;em&gt;sample&lt;/em&gt;&amp;';

        foreach (['title', 'canonical', 'charset', 'description', 'csrf-token', 'content-type', 'refresh'] as $key) {
            $html = $constructor->getTag($key, $payload);
            $this->assertStringContainsString($escaped, $html);
            $this->assertStringNotContainsString('<em>', $html);
        }

        $this->assertSame('<meta name="'.$escaped.'" content="value">'."\n", $constructor->getTag($payload, 'value'));
    }

    public function test_unicode_and_malformed_utf8_are_handled_safely(): void
    {
        $constructor = new TagConstructor();
        $this->assertSame("<title>Räksmörgås 日本語</title>\n", $constructor->getTag('title', 'Räksmörgås 日本語'));
        $this->assertSame("<title>invalid\u{FFFD}</title>\n", $constructor->getTag('title', "invalid\xFF"));
        $this->assertSame("<title>&lt;</title>\n", $constructor->getTag('title', '&lt;'));
    }
}
