<?php

namespace app\middlewares;

class GestionnaireMiddleware extends RoleMiddleware
{
    /** Gestionnaire et administrateur (hiérarchie définie dans has_role()). */
    protected string $requiredRole = 'gestionnaire';
}
