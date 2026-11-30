<?php

namespace App\Dashboard;

use App\Models\Dashboard;
use App\Models\PushNotification;
use Illuminate\Support\Collection;

/**
 * The push telling users their dashboards are back after the check. In Indonesian, like the app's default language:
 * the server doesn't know each user's language.
 */
final class DashboardsUpdatedMessage
{
    private const NO_CATEGORY = 'lainnya';

    /**
     * One dashboard opens it; several open the Dashboard tab.
     *
     * @param  Collection<int, Dashboard>  $dashboards  at least one
     * @return array{kind: string, title: string, body: string, target: string, target_id: int|null}
     */
    public static function for(Collection $dashboards): array
    {
        $dashboards = $dashboards->values();
        $count = $dashboards->count();
        if ($count === 1) {
            $dashboard = $dashboards->first();
            $where = $dashboard->category ? " di kategori {$dashboard->category}" : '';

            return self::message('Dashboard sudah diupdate', "“{$dashboard->title}”$where sudah bisa dibuka.", $dashboard->id);
        }

        $byCategory = $dashboards->countBy(fn (Dashboard $d) => $d->category ?: self::NO_CATEGORY);
        $body = $byCategory->count() === 1 && $byCategory->keys()->first() !== self::NO_CATEGORY
            ? "Kategori {$byCategory->keys()->first()} sudah bisa dibuka."
            : $byCategory->map(fn (int $n, string $category) => "$n di $category")->implode(', ').'.';

        return self::message("$count Dashboard sudah diupdate", $body, null);
    }

    private static function message(string $title, string $body, ?int $dashboardId): array
    {
        return [
            'kind' => PushNotification::KIND_DASHBOARD_UPDATED,
            'title' => $title,
            'body' => $body,
            'target' => 'dashboard',
            'target_id' => $dashboardId,
        ];
    }
}
