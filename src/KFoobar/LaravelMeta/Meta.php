<?php

namespace KFoobar\LaravelMeta;

use KFoobar\LaravelMeta\Support\NullableMetaMethods;
use KFoobar\LaravelMeta\Support\Php70MetaMethods;

// PHP 7.0 and PHP 8.4 require different syntax for nullable parameters.
if (PHP_VERSION_ID < 70100) {
    class_alias(Php70MetaMethods::class, MetaMethods::class);
} else {
    class_alias(NullableMetaMethods::class, MetaMethods::class);
}

class Meta
{
    use MetaMethods;

    protected $metas = [];
    protected $title;

    private $_constructor;

    /**
     * Constructs a new instance.
     */
    public function __construct()
    {
        $this->_constructor = new TagContructor();
    }

    /**
     * Magic getters and setters.
     *
     * @param string $method
     * @param array $params
     *
     * @return mixed
     */
    public function __call(string $method, array $params = [])
    {
        $property = lcfirst(substr($method, 3));

        if (strncasecmp($method, 'get', 3) === 0) {
            return $this->get($property, $params[0] ?? null);
        }

        if (strncasecmp($method, 'set', 3) === 0) {
            return $this->set($property, $params[0] ?? null);
        }

        return false;
    }

    /**
     * Sets the value of a propery.
     *
     * @param string $key
     * @param mixed $value
     *
     * @return void
     */
    public function set(string $key, $value)
    {
        $method = sprintf('set%s', ucfirst($key));

        if ($key !== '' && method_exists($this, $method)) {
            $this->{$method}($value);
        } elseif ($this->isMetadataProperty($key)) {
            $this->{$key} = $value;
        } else {
            $this->metas[$key] = $value;
        }
    }

    private function read(string $key, $default)
    {
        $method = sprintf('get%s', ucfirst($key));

        if ($key !== '' && method_exists($this, $method)) {
            return $this->{$method}($default);
        }

        if ($key === 'csrf-token' && !array_key_exists($key, $this->metas)) {
            $value = app()->bound('session') ? csrf_token() : null;
        } else {
            $value = $this->isMetadataProperty($key) ? ($this->{$key} ?? null) : ($this->metas[$key] ?? null);
        }

        return $this->hasValue($value) ? $value : $default;
    }

    /**
     * Check if a propery or key exists.
     *
     * @param string $key
     *
     * @return bool
     */
    public function has(string $key)
    {
        return $this->hasValue($this->get($key));
    }

    private function isMetadataProperty(string $key): bool
    {
        return $key !== 'metas' && $key !== '_constructor' && property_exists($this, $key);
    }

    private function hasValue($value): bool
    {
        return $value !== null && $value !== '' && $value !== false && $value !== [];
    }

    private function render(string $key, $default)
    {
        if (is_null($value = $this->get($key, $default))) {
            return;
        }

        if (!$this->_constructor instanceof TagContructor) {
            $this->_constructor = new TagContructor;
        }

        return $this->_constructor->getTag($key, $value);
    }
}
