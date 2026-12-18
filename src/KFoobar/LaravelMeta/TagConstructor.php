<?php

namespace KFoobar\LaravelMeta;

use Illuminate\Support\Str;

class TagConstructor
{
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', false);
    }

    public function getTag(string $key, string $value): string
    {
        $type = Str::camel($key);
        $name = self::escape($key);
        $content = self::escape($value);

        $tag = match (strtolower($type)) {
            'title' => sprintf('<title>%s</title>', $content),
            'canonical' => sprintf('<link rel="canonical" href="%s">', $content),
            'charset' => sprintf('<meta charset="%s">', $content),
            'contenttype', 'refresh' => sprintf('<meta http-equiv="%s" content="%s">', $name, $content),
            default => sprintf('<meta name="%s" content="%s">', $name, $content),
        };

        return $tag."\n";
    }
}
