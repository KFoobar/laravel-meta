<?php

namespace KFoobar\LaravelMeta\Support;

trait Php70MetaMethods
{
    public function setTitle(string $title = null)
    {
        $this->title = trim($title ?? '');
    }

    public function getTitle(string $default = null)
    {
        return $this->hasValue($this->title) ? $this->title : $default;
    }

    public function get(string $key, string $default = null)
    {
        return $this->read($key, $default);
    }

    public function tag(string $key, string $default = null)
    {
        return $this->render($key, $default);
    }
}
