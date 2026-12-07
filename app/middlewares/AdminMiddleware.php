<?php

namespace app\middlewares;

class AdminMiddleware extends RoleMiddleware
{
    protected string $requiredRole = 'administrateur';
}
