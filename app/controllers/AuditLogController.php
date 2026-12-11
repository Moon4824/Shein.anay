<?php

namespace app\controllers;

use app\models\AuditLogModel;
use Flight;

class AuditLogController
{
    /** GET /admin/journal — réservé aux administrateurs par le routeur. */
    public function index(): void
    {
        $query = Flight::request()->query;
        $action = trim((string) ($query['action'] ?? ''));
        $userId = max(0, (int) ($query['user_id'] ?? 0));
        $from   = trim((string) ($query['from'] ?? ''));
        $to     = trim((string) ($query['to'] ?? ''));
        $page   = max(1, (int) ($query['page'] ?? 1));

        $total = AuditLogModel::count($action, $userId, $from, $to);
        $pages = max(1, (int) ceil($total / AuditLogModel::perPage()));
        $page  = min($page, $pages);
        $logs  = AuditLogModel::paginate($page, $action, $userId, $from, $to);

        render('admin/audit_log', [
            'title'   => 'Journal des actions sensibles',
            'logs'    => $logs,
            'actions' => AuditLogModel::actions(),
            'users'   => AuditLogModel::users(),
            'action'  => $action,
            'userId'  => $userId,
            'from'    => $from,
            'to'      => $to,
            'page'    => $page,
            'pages'   => $pages,
            'total'   => $total,
            'crumbs'  => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Administration'],
                ['label' => 'Journal des actions'],
            ],
        ]);
    }
}
