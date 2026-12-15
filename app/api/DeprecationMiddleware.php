<?php

namespace app\api;

use flight\Engine;

class DeprecationMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $this->app->response()->header('Deprecation', 'true');
        $this->app->response()->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $this->app->response()->header('Link', '</api/v2/orders>; rel="successor-version"');
    }
}
