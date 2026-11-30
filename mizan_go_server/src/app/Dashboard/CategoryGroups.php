<?php

namespace App\Dashboard;

use App\Models\DashboardCategory;
use Illuminate\Support\Collection;

/**
 * Dashboards grouped by category for the admin lists, in the order of the category tiles in the app: categories with
 * settings first, then the others by name, uncategorized last.
 */
class CategoryGroups
{
    /** @var Collection<string, DashboardCategory> */
    private Collection $settings;

    public function __construct()
    {
        $this->settings = DashboardCategory::orderBy('sort_order')->orderBy('name')->get()->keyBy('name');
    }

    /** Sort key of category $name; null or '' = uncategorized. */
    public function rank(?string $name): array
    {
        if (blank($name)) {
            return [2, ''];
        }

        return $this->settings->has($name) ? [0, $this->settings->keys()->search($name)] : [1, mb_strtolower($name)];
    }

    /**
     * @return Collection<string, array{name: string, color: ?string, items: Collection}>
     */
    public function of(Collection $dashboards): Collection
    {
        return $dashboards->groupBy(fn ($d) => $d->category ?: '')
            ->sortBy(fn ($items, $name) => $this->rank($name))
            ->map(fn ($items, $name) => [
                'name' => $name,
                'color' => $name !== '' ? ($this->settings[$name]?->color ?? CategoryColor::guess($name))->hex() : null,
                'items' => $items,
            ]);
    }
}
