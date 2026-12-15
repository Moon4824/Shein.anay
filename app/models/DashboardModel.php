<?php

namespace app\models;

/** Indicateurs du tableau de bord, calculés depuis les mêmes requêtes que les listes. */
class DashboardModel
{
    /** Période demandée, ou mois courant par défaut. */
    public static function period(array $query): array
    {
        $from = self::validDate($query['from'] ?? '') ?: date('Y-m-01');
        $to   = self::validDate($query['to'] ?? '') ?: date('Y-m-t');

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private static function validDate(mixed $value): string
    {
        $value = (string) $value;
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }

    /**
     * Statistiques + évolution du CA.
     * Les commandes viennent de OrderModel::paginate(), comme dans la liste :
     * mêmes filtres, même exclusion des lignes supprimées.
     */
    public static function data(string $from, string $to, int $userId, bool $all): array
    {
        $orders = OrderModel::paginate(1, 'date', 'desc', '', '', $from, $to, $userId, $all, 10000);
        $count  = OrderModel::count('', '', $from, $to, $userId, $all);

        $ca = 0.0;
        $nonCancelled = 0;
        $pending = 0;
        $today = 0;
        $perDay = [];
        $todayDate = date('Y-m-d');

        foreach ($orders as $order) {
            $status = (string) $order['statut'];
            $amount = (float) $order['montant'];
            $date   = substr((string) $order['date'], 0, 10);

            if ($status !== 'cancelled') {
                $ca += $amount;
                $nonCancelled++;
                $perDay[$date] = ($perDay[$date] ?? 0.0) + $amount;
            }
            if (in_array($status, ['draft', 'validated'], true)) {
                $pending++;
            }
            if ($date === $todayDate && $status !== 'cancelled') {
                $today++;
            }
        }

        ksort($perDay);

        return [
            'orders'      => $orders,
            'total'       => $count,
            'ca'          => round($ca, 2),
            'pending'     => $pending,
            'avg'         => $nonCancelled > 0 ? round($ca / $nonCancelled, 2) : 0.0,
            'today'       => $today,
            'evolution'   => self::evolution($perDay, $from, $to),
        ];
    }

    /** Séries pour le graphique : par jour, ou par mois si la période est longue. */
    private static function evolution(array $perDay, string $from, string $to): array
    {
        // Deux mois différents, même consécutifs : on passe au regroupement mensuel.
        $byMonth = substr($from, 0, 7) !== substr($to, 0, 7);

        $values = [];
        if ($byMonth === true) {
            foreach ($perDay as $day => $amount) {
                $month = substr($day, 0, 7);
                $values[$month] = ($values[$month] ?? 0.0) + $amount;
            }
        } else {
            $values = $perDay;

            $cursor = strtotime($from);
            $end    = strtotime($to);
            while ($cursor !== false && $cursor <= $end) {
                $day = date('Y-m-d', $cursor);
                if (!array_key_exists($day, $values)) {
                    $values[$day] = 0.0;
                }
                $cursor = strtotime('+1 day', $cursor);
            }
            ksort($values);
        }

        $labels = [];
        $data = [];
        foreach ($values as $key => $amount) {
            $labels[] = $byMonth === true ? date('m/Y', strtotime($key . '-01')) : date('d/m', strtotime($key));
            $data[] = round($amount, 2);
        }

        return ['labels' => $labels, 'values' => $data, 'group' => $byMonth ? 'month' : 'day'];
    }


    /**
     * Produits actifs en stock bas : stock <= seuil_alerte.
     * Requête SQL côté base (pas de filtrage PHP ligne par ligne).
     */
    public static function lowStockProducts(int $limit = 10): array
    {
        return \Flight::db()->fetchAll(
            'SELECT p.id, p.nom, p.stock, p.seuil_alerte, c.nom AS categorie
             FROM product p
             JOIN categorie c ON c.id = p.categorie_id
             WHERE p.deleted_at IS NULL
               AND p.stock <= p.seuil_alerte
             ORDER BY p.stock ASC, p.nom ASC
             LIMIT :limit',
            ['limit' => $limit]
        );
    }

    public static function lowStockCount(): int
    {
        return (int) \Flight::db()->fetchField(
            'SELECT COUNT(*)
             FROM product p
             WHERE p.deleted_at IS NULL
               AND p.stock <= p.seuil_alerte'
        );
    }

    /**
     * Commandes en retard : non supprimées, statut courant draft/validated,
     * et date de commande antérieure à J-3 (délai de traitement dépassé).
     */
    public static function lateOrders(int $limit = 10): array
    {
        return \Flight::db()->fetchAll(
            "SELECT t.id, t.date, t.montant, t.nom, t.prenom, t.statut
             FROM (
                SELECT o.id, o.\"date\", o.montant, u.nom, u.prenom,
                       (SELECT os.code FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s.\"date\" DESC, s.id DESC LIMIT 1) AS statut
                FROM \"order\" o
                JOIN user u ON u.id = o.client_id
                WHERE o.deleted_at IS NULL
             ) t
             WHERE t.statut IN ('draft', 'validated')
               AND date(t.\"date\") <= date('now', '-3 day')
             ORDER BY t.\"date\" ASC, t.id ASC
             LIMIT :limit",
            ['limit' => $limit]
        );
    }

    public static function lateOrdersCount(): int
    {
        return (int) \Flight::db()->fetchField(
            "SELECT COUNT(*)
             FROM (
                SELECT o.id, o.\"date\",
                       (SELECT os.code FROM orders_status s
                        JOIN order_status os ON os.id = s.status_id
                        WHERE s.order_id = o.id ORDER BY s.\"date\" DESC, s.id DESC LIMIT 1) AS statut
                FROM \"order\" o
                WHERE o.deleted_at IS NULL
             ) t
             WHERE t.statut IN ('draft', 'validated')
               AND date(t.\"date\") <= date('now', '-3 day')"
        );
    }
}
