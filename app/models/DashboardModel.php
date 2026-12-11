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
}
