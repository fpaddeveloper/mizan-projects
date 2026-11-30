<?php

namespace App\Dashboard;

use App\Live\LiveUpdates;
use App\Models\Dashboard;
use App\Models\DashboardCategory;
use App\Models\DashboardFilter;
use App\Models\User;
use App\Push\Audience;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Looker Studio dashboards in the app: admins add dashboards (embed URL, optional thumbnail, filters) and the app shows
 * them as a list of cards. Each filter is filled from a user profile attribute (area, branch, division, ...):
 * - users who see the filter button pick a value from the system's list (branches only within their own area);
 * - everyone else gets their own profile value; an empty profile field -> no filter or the dashboard is hidden.
 *
 * Ported from DashboardService.kt in mizan-server.
 */
class DashboardService
{
    public const MAX_FILTERS = 10;

    public const MAX_THUMBNAIL_BYTES = 5 * 1024 * 1024;

    private const PARAM_ID = '/^[A-Za-z0-9_]{1,50}$/';

    /** Button choices per attribute (and area for tied ones), so a request reads each list once. */
    private array $choiceCache = [];

    /** @var array{hash?: string, dashboards?: Collection<int, Dashboard>} active dashboards of this worker, see activeWithFilters() */
    private static array $active = [];

    /**
     * Dashboards shown to $user, with URLs already filtered for their profile.
     *
     * @return array<int, array{id:int,title:string,description:?string,category:?string,thumbnailUrl:?string,url:string,filters:array,available:bool,downSince:?string}>
     */
    public function forUser(?User $user): array
    {
        $maintained = $this->maintainedIds($user);
        $result = [];
        foreach ($this->activeWithFilters() as $dashboard) {
            $resolved = $this->resolve($dashboard, $user);
            if ($resolved === null) {
                continue;
            }
            $result[] = $this->card($dashboard, $resolved, isset($maintained[$dashboard->id]));
        }

        return $result;
    }

    /**
     * One dashboard card for the app. $resolved = resolve() for the viewer; null (a filter hides it from them) only
     * reaches here for a maintainer, who then gets the report without filters. While the dashboard is taken down the
     * card stays but its URL is empty, so the app shows "not available yet"; $canOpenWhileDown (its maintainers) still
     * get the URL to check it before tapping Finish.
     */
    public function card(Dashboard $dashboard, ?array $resolved, bool $canOpenWhileDown): array
    {
        $down = $dashboard->isDown();

        return [
            'id' => $dashboard->id,
            'title' => $dashboard->title,
            'description' => $dashboard->description,
            'category' => $dashboard->category,
            'thumbnailUrl' => $dashboard->thumbnailUrl(),
            // Empty instead of missing, so the app always gets the key
            'url' => $down && ! $canOpenWhileDown ? '' : ($resolved['url'] ?? LookerUrl::build($dashboard->embed_url, [])),
            // Filter buttons next to the title (only those this user's position may see)
            'filters' => $resolved['buttons'] ?? [],
            'available' => ! $down,
            'downSince' => $down ? $dashboard->down_since?->toIso8601ZuluString() : null,
        ];
    }

    public function maintains(?User $user, int $dashboardId): bool
    {
        return isset($this->maintainedIds($user)[$dashboardId]);
    }

    /** @return array<int, true> dashboard id => true */
    private function maintainedIds(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return DB::table('dashboard_maintainers')->where('user_id', $user->id)->pluck('dashboard_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /**
     * URL of dashboard $id with the user's picks in the filter buttons. Only filters whose button this user sees, and
     * only values in their button's choices; anything else is rejected.
     *
     * @param  array<string, string>  $selections  filter id => value
     */
    /** The active dashboard $id if $user may see it, else null. */
    public function visibleTo(?User $user, int $id): ?Dashboard
    {
        $dashboard = $this->activeWithFilters()->firstWhere('id', $id);

        return $dashboard && $this->resolve($dashboard, $user) !== null ? $dashboard : null;
    }

    public function urlForUser(?User $user, int $id, array $selections): array
    {
        $dashboard = $this->activeWithFilters()->firstWhere('id', $id) ?? throw $this->notFound();
        if ($dashboard->isDown() && ! $this->maintains($user, $id)) {
            throw new DashboardException(423, 'dashboard_unavailable', 'This dashboard is being checked and is not available yet.');
        }

        foreach ($selections as $paramId => $value) {
            $filter = $dashboard->filters->firstWhere('param_id', (string) $paramId);
            $choices = $filter ? $this->buttonChoices($filter, $user) : null;
            if ($choices === null) {
                throw new DashboardException(403, 'filter_not_allowed', "Filter $paramId cannot be changed.");
            }
            // Letter case doesn't matter; the choice's own spelling is used from here on
            $match = self::findIgnoringCase($choices, (string) $value);
            if ($match === null) {
                $this->bad('invalid_value', "Value \"$value\" is not one of the options of filter ".($filter->button_label ?? $paramId).'.');
            }
            $selections[$paramId] = $match;
        }

        $resolved = $this->resolve($dashboard, $user, $selections) ?? throw $this->notFound();

        return ['url' => $resolved['url']];
    }

    // Admin

    /** @return Collection<int, Dashboard> */
    public function adminList(): Collection
    {
        return Dashboard::with('filters')->orderBy('sort_order')->orderBy('id')->get();
    }

    /** Categories already in use, for the form's suggestions. */
    public function categories(): array
    {
        return collect(array_column($this->adminCategories(), 'name'))->all();
    }

    /**
     * Category tiles in the app: categories of the dashboards $user sees, with their icon, color and dashboard count.
     *
     * @return array<int, array{name:string,icon:string,color:string,count:int}>
     */
    public function categoriesForUser(?User $user): array
    {
        $counts = array_count_values(array_filter(array_column($this->forUser($user), 'category'), 'is_string'));

        return array_map(fn (array $row) => [
            'name' => $row['name'],
            'icon' => $row['icon']->value,
            'color' => $row['color']->value,
            'count' => $row['count'],
        ], $this->categoryRows($counts));
    }

    /**
     * Every category the admin made plus every category a dashboard uses (active or not), with its looks.
     *
     * @return array<int, array{name:string,icon:CategoryIcon,color:CategoryColor,sortOrder:int,count:int,saved:bool}>
     */
    public function adminCategories(): array
    {
        $counts = Dashboard::whereNotNull('category')->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category');
        $empty = DashboardCategory::whereNotIn('name', $counts->keys())->pluck('name')->mapWithKeys(fn ($name) => [$name => 0]);

        return $this->categoryRows(array_map('intval', $counts->all()) + $empty->all());
    }

    public function saveCategory(string $name, CategoryIcon $icon, CategoryColor $color, int $sortOrder): DashboardCategory
    {
        $this->changed();

        return DashboardCategory::updateOrCreate(['name' => $name], ['icon' => $icon, 'color' => $color, 'sort_order' => $sortOrder]);
    }

    /** Renames a category and moves its dashboards along. */
    public function renameCategory(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to) {
            Dashboard::where('category', $from)->update(['category' => $to]);
            DashboardCategory::where('name', $from)->update(['name' => $to]);
        });
        $this->changed();
    }

    /** Removes a category; its dashboards stay, without a category. */
    public function deleteCategory(string $name): void
    {
        DB::transaction(function () use ($name) {
            Dashboard::where('category', $name)->update(['category' => null]);
            DashboardCategory::where('name', $name)->delete();
        });
        $this->changed();
    }

    /**
     * Looks of each category in $counts (name => dashboards), in the admin's order. Categories nobody has set up yet
     * get a guessed icon and color, and go last.
     */
    private function categoryRows(array $counts): array
    {
        $saved = DashboardCategory::whereIn('name', array_keys($counts))->get()->keyBy('name');
        $rows = [];
        foreach ($counts as $name => $count) {
            $name = (string) $name;
            $category = $saved->get($name);
            $rows[] = [
                'name' => $name,
                'icon' => $category?->icon ?? CategoryIcon::guess($name),
                'color' => $category?->color ?? CategoryColor::guess($name),
                'sortOrder' => $category?->sort_order ?? PHP_INT_MAX,
                'count' => $count,
                'saved' => $category !== null,
            ];
        }
        usort($rows, fn ($a, $b) => [$a['sortOrder'], mb_strtolower($a['name'])] <=> [$b['sortOrder'], mb_strtolower($b['name'])]);

        return $rows;
    }

    public function find(int $id): Dashboard
    {
        return Dashboard::with('filters')->find($id) ?? throw $this->notFound();
    }

    /** @param  array{title:string,description:?string,category?:?string,embedUrl:string,sortOrder:int,active:bool,filters:array}  $request */
    public function create(string $actor, array $request): Dashboard
    {
        return DB::transaction(function () use ($actor, $request) {
            $dashboard = new Dashboard(['title' => '', 'embed_url' => '', 'created_by' => $actor]);
            $this->apply($dashboard, $request);
            $this->changed();

            return $dashboard->fresh('filters');
        });
    }

    public function update(int $id, array $request): Dashboard
    {
        return DB::transaction(function () use ($id, $request) {
            $dashboard = $this->find($id);
            $this->apply($dashboard, $request);
            $dashboard->touch();
            $this->changed();

            return $dashboard->fresh('filters');
        });
    }

    public function setActive(int $id, bool $active): Dashboard
    {
        $dashboard = $this->find($id);
        $dashboard->update(['active' => $active]);
        $this->changed();

        return $dashboard;
    }

    public function delete(int $id): void
    {
        $dashboard = Dashboard::find($id) ?? throw $this->notFound();
        $thumbnail = $dashboard->thumbnail_path;
        $dashboard->delete();
        $this->changed();
        if ($thumbnail) {
            Storage::disk('public')->delete($thumbnail);
        }
    }

    /** Set the thumbnail from a JPEG/PNG photo (max 5 MB). */
    public function setThumbnail(int $id, UploadedFile $file): Dashboard
    {
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
            $this->bad('invalid_thumbnail', 'Thumbnail must be a JPEG or PNG image.');
        }
        if ($file->getSize() > self::MAX_THUMBNAIL_BYTES) {
            $this->bad('invalid_thumbnail', 'Thumbnail is larger than 5 MB.');
        }

        $dashboard = Dashboard::find($id) ?? throw $this->notFound();
        $previous = $dashboard->thumbnail_path;
        $path = $file->storeAs('dashboards', Str::uuid().'.'.($file->getMimeType() === 'image/png' ? 'png' : 'jpg'), 'public');
        $dashboard->update(['thumbnail_path' => $path]);
        $this->changed();
        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return $this->find($id);
    }

    public function removeThumbnail(int $id): Dashboard
    {
        $dashboard = Dashboard::find($id) ?? throw $this->notFound();
        $previous = $dashboard->thumbnail_path;
        $dashboard->update(['thumbnail_path' => null]);
        $this->changed();
        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return $this->find($id);
    }

    // Helpers

    /** @return Collection<int, Dashboard> */
    /**
     * Who sees a dashboard depends on each person's profile and its filters, so a change reaches everyone signed in;
     * their phones spread the reloads over a few seconds.
     */
    private function changed(): void
    {
        app(LiveUpdates::class)->everyone(LiveUpdates::DASHBOARDS);
    }

    /**
     * Every app request reads the whole list, the same for everyone, so an Octane worker keeps it in memory for as long
     * as the two tables hold exactly the same rows. Hashing their rows costs one small query and catches every kind of
     * change (admin form, CSV, takedown, Finish, a plain SQL update). The hash is read before the rows, so a write in
     * between only leaves newer rows under an older hash, which the next request replaces.
     * The models are shared by later requests: read them, never change them.
     */
    private function activeWithFilters(): Collection
    {
        $hash = DB::getDriverName() === 'pgsql'
            ? DB::selectOne(<<<'SQL'
                select md5(
                    coalesce((select string_agg(d::text, '|' order by d.id) from dashboards d), '')
                    || '#' || coalesce((select string_agg(f::text, '|' order by f.id) from dashboard_filters f), '')
                ) as hash
                SQL)->hash
            // SQLite in the tests
            : md5(serialize([DB::table('dashboards')->orderBy('id')->get(), DB::table('dashboard_filters')->orderBy('id')->get()]));

        if ((self::$active['hash'] ?? null) !== $hash) {
            self::$active = [
                'hash' => $hash,
                'dashboards' => Dashboard::with('filters')->where('active', true)->orderBy('sort_order')->orderBy('id')->get(),
            ];
        }

        return self::$active['dashboards'];
    }

    /**
     * What $user gets for $dashboard; null = the dashboard is not shown to them (outside its audience, or an empty
     * profile field on a HIDE filter).
     * $selections = the user's picks in filter buttons (already validated). A button with no pick means "All": every
     * choice in the user's dropdown is applied (for a branch button: every branch of their area). Filters without a
     * button for this user use their own profile value. Also used by the admin preview (unsaved dashboard).
     *
     * @return array{url:string, applied:array<string, string[]>, buttons:array}|null
     */
    public function resolve(Dashboard $dashboard, ?User $user, array $selections = []): ?array
    {
        $audience = $dashboard->audienceOf();
        if ($user === null ? ! $audience->everyone : ! $audience->includes($user)) {
            return null;
        }
        $applied = [];
        $buttons = [];
        foreach ($dashboard->filters as $filter) {
            $attribute = $filter->attribute;
            if ($attribute === null) {
                continue;
            }
            $choices = $this->buttonChoices($filter, $user);
            if ($choices !== null) {
                $pick = $selections[$filter->param_id] ?? null;
                $buttons[] = [
                    'paramId' => $filter->param_id,
                    'label' => $filter->button_label ?? $filter->param_id,
                    'values' => $choices,
                    'selected' => $pick,
                ];
                $applied[$filter->param_id] = $pick !== null ? [$pick] : $choices;

                continue;
            }
            $value = $user ? $attribute->read($user) : null;
            if ($value !== null) {
                $applied[$filter->param_id] = [$value];
            } elseif ($filter->unmatched === UnmatchedBehavior::HIDE) {
                return null;
            }
        }

        // Every letter-case form is sent, so the filter matches however the report writes the value
        $params = array_map(fn (array $values) => LookerUrl::filterValue(...LookerUrl::caseVariants(...$values)), $applied);

        return ['url' => LookerUrl::build($dashboard->embed_url, $params), 'applied' => $applied, 'buttons' => $buttons];
    }

    /** Choices in the filter button $user sees; null = no button for them, the filter comes from their profile. */
    private function buttonChoices(DashboardFilter $filter, ?User $user): ?array
    {
        $attribute = $filter->attribute;
        if ($attribute === null || ! $filter->buttonVisibleTo($user)) {
            return null;
        }
        $key = $attribute->value.($attribute->isTiedToArea() ? '|'.ProfileAttribute::AREA->read($user) : '');
        $choices = $this->choiceCache[$key] ??= $attribute->valuesFor($user);

        // Nothing to pick (e.g. no area on the profile): treated like a user without the button
        return $choices === [] ? null : $choices;
    }

    private static function findIgnoringCase(array $choices, string $value): ?string
    {
        $needle = mb_strtolower(trim($value));
        foreach ($choices as $choice) {
            if (mb_strtolower($choice) === $needle) {
                return $choice;
            }
        }

        return null;
    }

    private function apply(Dashboard $dashboard, array $request): void
    {
        $title = trim((string) ($request['title'] ?? ''));
        $description = trim((string) ($request['description'] ?? ''));
        $description = $description === '' ? null : $description;
        $category = trim((string) ($request['category'] ?? ''));
        $category = $category === '' ? null : $category;
        $embedUrl = trim((string) ($request['embedUrl'] ?? ''));
        $filters = $request['filters'] ?? [];

        if ($title === '' || mb_strlen($title) > 80) {
            $this->bad('invalid_title', 'Title is required (max 80 characters).');
        }
        if ($description !== null && mb_strlen($description) > 300) {
            $this->bad('invalid_description', 'Description is max 300 characters.');
        }
        if ($category !== null && mb_strlen($category) > 50) {
            $this->bad('invalid_category', 'Category is max 50 characters.');
        }
        $parts = parse_url($embedUrl);
        if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || blank($parts['host'] ?? null) || strlen($embedUrl) > 1000) {
            $this->bad('invalid_url', 'The embed URL must start with https:// (max 1000 characters).');
        }
        $queryKeys = array_map(fn ($p) => strstr($p, '=', true) ?: $p, explode('&', $parts['query'] ?? ''));
        if (in_array('params', $queryKeys, true)) {
            $this->bad('invalid_url', 'Remove the "params" parameter from the embed URL; filters are set in the filter list.');
        }
        if (count($filters) > self::MAX_FILTERS) {
            $this->bad('too_many_filters', 'Max '.self::MAX_FILTERS.' filters per dashboard.');
        }

        $newFilters = [];
        foreach (array_values($filters) as $index => $f) {
            $paramId = trim((string) ($f['paramId'] ?? ''));
            if (! preg_match(self::PARAM_ID, $paramId)) {
                $this->bad('invalid_param_id', 'Filter ID '.($index + 1).' is not valid (letters, digits, underscore; e.g. df25).');
            }
            $attribute = ProfileAttribute::tryFrom((string) ($f['attribute'] ?? ''))
                ?? $this->bad('invalid_attribute', "Filter $paramId: pick the profile attribute to match.");
            $userSelectable = (bool) ($f['userSelectable'] ?? false);
            $unmatched = UnmatchedBehavior::tryFrom((string) ($f['unmatched'] ?? 'NO_FILTER')) ?? UnmatchedBehavior::NO_FILTER;

            $buttonLabel = trim((string) ($f['buttonLabel'] ?? ''));
            $buttonLabel = $buttonLabel === '' ? null : $buttonLabel;
            if ($userSelectable && ($buttonLabel === null || mb_strlen($buttonLabel) > 40)) {
                $this->bad('invalid_button_label', "Filter $paramId: the button label is required (max 40 characters).");
            }
            $positions = LookerUrl::splitItems(implode("\n", $f['visiblePositions'] ?? []));
            foreach ($positions as $p) {
                if (mb_strlen($p) > 100) {
                    $this->bad('invalid_positions', "Filter $paramId: position names are max 100 characters.");
                }
            }

            $newFilters[] = [
                'position' => $index,
                'param_id' => $paramId,
                'attribute' => $attribute,
                'unmatched' => $unmatched,
                'user_selectable' => $userSelectable,
                'button_label' => $userSelectable ? $buttonLabel : null,
                'visible_positions' => $userSelectable && $positions !== [] ? implode("\n", $positions) : null,
            ];
        }

        $ids = array_column($newFilters, 'param_id');
        foreach (array_count_values($ids) as $id => $count) {
            if ($count > 1) {
                $this->bad('duplicate_param_id', "Filter ID $id is used more than once.");
            }
        }

        // Left as it is when the request has none (e.g. a CSV import)
        if (array_key_exists('audience', $request)) {
            $audience = Audience::fromArray((array) $request['audience']);
            if ($audience->isEmpty()) {
                $this->bad('invalid_audience', 'Choose who sees this dashboard.');
            }
            $dashboard->audience = $audience->everyone ? null : $audience->toArray();
        }

        $dashboard->fill([
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'embed_url' => $embedUrl,
            'sort_order' => max(-1000, min(1000, (int) ($request['sortOrder'] ?? 0))),
            'active' => (bool) ($request['active'] ?? true),
        ])->save();

        // Filters are replaced as a whole on every save
        $dashboard->filters()->delete();
        $dashboard->filters()->createMany($newFilters);
    }

    private function notFound(): DashboardException
    {
        return new DashboardException(404, 'not_found', 'Dashboard not found.');
    }

    private function bad(string $code, string $message): never
    {
        throw new DashboardException(400, $code, $message);
    }
}
