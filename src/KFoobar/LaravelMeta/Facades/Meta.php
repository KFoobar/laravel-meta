<?php

namespace KFoobar\LaravelMeta\Facades;

use Illuminate\Support\Facades\Facade;

class Meta extends Facade
{
    public static function getFacadeRoot()
    {
        return static::$app ? static::$app[static::getFacadeAccessor()] : parent::getFacadeRoot();
    }

    protected static function getFacadeAccessor()
    {
        return 'meta';
    }
}
