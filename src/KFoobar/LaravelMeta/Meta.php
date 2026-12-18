<?php

namespace KFoobar\LaravelMeta;

class Meta
{
    protected array $metas = [];

    protected ?string $title = null;

    public function __construct(private ?TagConstructor $constructor = null)
    {
    }

    public function __call(string $method, array $parameters = []): mixed
    {
        $property = lcfirst(substr($method, 3));

        if (strncasecmp($method, 'get', 3) === 0) {
            return $this->get($property, $parameters[0] ?? null);
        }

        if (strncasecmp($method, 'set', 3) === 0) {
            $this->set($property, $parameters[0] ?? null);

            return null;
        }

        return false;
    }

    public function setTitle(?string $title = null): void
    {
        $this->title = trim($title ?? '');
    }

    public function getTitle(?string $default = null): ?string
    {
        return $this->hasValue($this->title) ? $this->title : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $method = 'set'.ucfirst($key);

        if ($key !== '' && method_exists($this, $method)) {
            $this->{$method}($value);

            return;
        }

        if ($key !== 'metas' && $key !== 'constructor' && property_exists($this, $key)) {
            $this->{$key} = $value;

            return;
        }

        $this->metas[$key] = $value;
    }

    public function get(string $key, ?string $default = null): mixed
    {
        $method = 'get'.ucfirst($key);

        if ($key !== '' && method_exists($this, $method)) {
            return $this->{$method}($default);
        }

        if ($key !== 'metas' && $key !== 'constructor' && property_exists($this, $key)) {
            $value = $this->{$key} ?? null;
        } elseif ($key === 'csrf-token' && !array_key_exists($key, $this->metas)) {
            $value = app()->bound('session') ? csrf_token() : null;
        } else {
            $value = $this->metas[$key] ?? null;
        }

        return $this->hasValue($value) ? $value : $default;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function tag(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key, $default);

        if ($value === null) {
            return null;
        }

        $this->constructor ??= new TagConstructor();

        return $this->constructor->getTag($key, $value);
    }

    private function hasValue(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== false && $value !== [];
    }
}
