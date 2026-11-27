<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Flush resolved auth guards after every request so a cached user from one
     * request never leaks into the next (Sanctum's RequestGuard caches users).
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);

        $this->app['auth']->forgetGuards();

        return $response;
    }
}
