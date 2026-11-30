<?php

namespace App\Livewire\Dashboards;

use App\Dashboard\DashboardException;
use App\Dashboard\DashboardService;
use App\Dashboard\ProfileAttribute;
use App\Dashboard\UnmatchedBehavior;
use App\Livewire\Concerns\PicksAudience;
use App\Models\Dashboard;
use App\Models\DashboardFilter;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Create / edit a dashboard: embed URL, thumbnail, who sees it, URL filters per profile attribute + preview as a given
 * user.
 */
class Form extends Component
{
    use PicksAudience;
    use WithFileUploads;

    public ?int $dashboardId = null;

    /** Set when the dashboard was saved but the thumbnail step failed: saving again updates instead of creating. */
    public ?int $savedId = null;

    public string $title = '';

    public string $description = '';

    public string $category = '';

    public string $embedUrl = '';

    public int $sortOrder = 0;

    public bool $active = true;

    public array $rows = [];

    public $thumbnail = null;

    public bool $removeThumbnail = false;

    public ?string $currentThumbnail = null;

    public ?string $errorMessage = null;

    /** "Preview as a user": the user whose view is shown. */
    public ?int $previewUserId = null;

    private static int $nextKey = 0;

    public function mount(DashboardService $service, ?int $id = null): void
    {
        $this->everyone = true;
        if ($id !== null) {
            try {
                $dashboard = $service->find($id);
            } catch (DashboardException) {
                abort(404);
            }
            $this->dashboardId = $dashboard->id;
            $this->title = $dashboard->title;
            $this->description = (string) $dashboard->description;
            $this->category = (string) $dashboard->category;
            $this->embedUrl = $dashboard->embed_url;
            $this->sortOrder = $dashboard->sort_order;
            $this->active = $dashboard->active;
            $this->currentThumbnail = $dashboard->thumbnailUrl();
            $this->fillAudience($dashboard->audienceOf());
            $this->rows = $dashboard->filters->map(fn (DashboardFilter $f) => [
                ...$this->newRow(),
                'paramId' => $f->param_id,
                'attribute' => ($f->attribute ?? ProfileAttribute::AREA)->value,
                'unmatched' => $f->unmatched->value,
                'userSelectable' => $f->user_selectable,
                'buttonLabel' => (string) $f->button_label,
                'visiblePositions' => $f->visiblePositions(),
            ])->all();
        }

        $this->previewUserId = User::where('is_active', true)->orderBy('name')->value('id');
    }

    private function newRow(): array
    {
        return [
            'key' => 'row-'.uniqid().'-'.self::$nextKey++,
            'paramId' => '',
            'attribute' => 'AREA',
            'unmatched' => 'NO_FILTER',
            'userSelectable' => false,
            'buttonLabel' => '',
            // empty = every position
            'visiblePositions' => [],
        ];
    }

    public function addRow(): void
    {
        if (count($this->rows) < DashboardService::MAX_FILTERS) {
            $this->rows[] = $this->newRow();
        }
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    /** Runs before a row field changes, so the previous value is still available. */
    public function updatingRows($value, string $key): void
    {
        [$index, $field] = explode('.', $key, 2) + [null, null];
        if (isset($this->rows[$index]) && $field === 'userSelectable') {
            $row = $this->rows[$index];
            $this->rows[$index]['buttonLabel'] = $row['buttonLabel'] ?: ProfileAttribute::from($row['attribute'])->buttonLabel();
        }
    }

    public function updatedThumbnail(): void
    {
        $this->removeThumbnail = false;
    }

    public function save(DashboardService $service)
    {
        $this->errorMessage = null;
        $file = $this->thumbnail;

        if ($file && ! in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
            $this->errorMessage = 'Thumbnail must be a JPEG or PNG image.';

            return;
        }
        if ($file && $file->getSize() > DashboardService::MAX_THUMBNAIL_BYTES) {
            $this->errorMessage = 'Thumbnail is larger than 5 MB.';

            return;
        }

        if ($this->audience->isEmpty()) {
            $this->errorMessage = 'Choose who sees this dashboard.';
            $this->addError('audience', 'Choose who sees this dashboard.');

            return;
        }

        $request = [
            'audience' => $this->audience->toArray(),
            'title' => $this->title,
            'description' => $this->description ?: null,
            'category' => $this->category ?: null,
            'embedUrl' => $this->embedUrl,
            'sortOrder' => $this->sortOrder,
            'active' => $this->active,
            'filters' => array_map(fn ($r) => [
                'paramId' => trim($r['paramId']),
                'attribute' => $r['attribute'],
                'unmatched' => $r['unmatched'],
                'userSelectable' => $r['userSelectable'],
                'buttonLabel' => $r['userSelectable'] ? trim($r['buttonLabel']) : null,
                'visiblePositions' => $r['userSelectable'] ? array_values($r['visiblePositions']) : [],
            ], $this->rows),
        ];

        $id = $this->dashboardId ?? $this->savedId;
        try {
            $saved = $id
                ? $service->update($id, $request)
                : $service->create(auth()->user()->email, $request);
        } catch (DashboardException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        try {
            if ($file) {
                $service->setThumbnail($saved->id, $file);
            } elseif ($this->removeThumbnail && $saved->thumbnail_path) {
                $service->removeThumbnail($saved->id);
            }
        } catch (\Throwable $e) {
            $this->savedId = $saved->id;
            $this->errorMessage = 'Dashboard saved, but the thumbnail failed: '.$e->getMessage();

            return;
        }

        session()->flash('success', "Dashboard “{$saved->title}” saved.");

        return $this->redirectRoute('dashboards.index', navigate: true);
    }

    public function delete(DashboardService $service)
    {
        if ($this->dashboardId) {
            $service->delete($this->dashboardId);
            session()->flash('success', 'Dashboard deleted.');
        }

        return $this->redirectRoute('dashboards.index', navigate: true);
    }

    /** What the app shows the preview user for the dashboard as it is in the form (same rules as the API). */
    private function preview(DashboardService $service): ?array
    {
        $user = $this->previewUserId ? User::find($this->previewUserId) : null;
        if ($user === null) {
            return null;
        }

        $filters = [];
        foreach ($this->rows as $i => $row) {
            $filters[] = new DashboardFilter([
                'position' => $i,
                'param_id' => trim($row['paramId']) ?: '(no ID)',
                'attribute' => $row['attribute'],
                'unmatched' => $row['unmatched'],
                'user_selectable' => $row['userSelectable'],
                'button_label' => trim($row['buttonLabel']) ?: null,
                'visible_positions' => implode("\n", $row['visiblePositions']),
            ]);
        }
        $audience = $this->audience;
        $dashboard = (new Dashboard(['embed_url' => $this->embedUrl, 'audience' => $audience->everyone ? null : $audience->toArray()]))
            ->setRelation('filters', new Collection($filters));
        $resolved = $service->resolve($dashboard, $user);
        if ($resolved === null && ! $audience->includes($user)) {
            return ['hidden' => true, 'url' => null, 'notes' => ['Not in “Who sees this dashboard” → dashboard hidden']];
        }
        if ($resolved === null) {
            $notes = $dashboard->filters
                ->filter(fn (DashboardFilter $f) => $f->unmatched === UnmatchedBehavior::HIDE && $f->attribute->read($user) === null)
                ->map(fn (DashboardFilter $f) => "{$f->param_id}: profile ".mb_strtolower($f->attribute->label()).' is empty → dashboard hidden')
                ->values()->all();

            return ['hidden' => true, 'url' => null, 'notes' => $notes];
        }

        $buttons = collect($resolved['buttons'])->keyBy('paramId');
        $notes = [];
        foreach ($dashboard->filters as $filter) {
            $id = $filter->param_id;
            $applied = $resolved['applied'][$id] ?? [];
            if ($button = $buttons->get($id)) {
                $choices = count($button['values']);
                // A long list (every division) is cut short, or the note fills the page
                $all = implode(', ', array_slice($applied, 0, 8)).(count($applied) > 8 ? ' +'.(count($applied) - 8).' more' : '');
                $notes[] = "$id: button “{$button['label']}” with $choices ".($choices === 1 ? 'choice' : 'choices')
                    .' — All = '.$all;
            } elseif ($applied) {
                $notes[] = "$id: “{$applied[0]}” from the profile";
            } else {
                $notes[] = "$id: profile ".mb_strtolower($filter->attribute->label()).' is empty → no filter';
            }
        }

        return ['hidden' => false, 'url' => $this->embedUrl ? $resolved['url'] : null, 'notes' => $notes];
    }

    public function render(DashboardService $service)
    {
        $thumbnailPreview = $this->thumbnail && method_exists($this->thumbnail, 'isPreviewable') && $this->thumbnail->isPreviewable()
            ? $this->thumbnail->temporaryUrl()
            : ($this->removeThumbnail ? null : $this->currentThumbnail);

        return view('livewire.dashboards.form', [
            // Values from the system, per attribute used in the filters
            'attributeValues' => collect($this->rows)->pluck('attribute')->unique()
                ->mapWithKeys(fn ($a) => [$a => ProfileAttribute::from($a)->values()])->all(),
            // Picked positions stay listed even when no active user has them
            'positions' => collect(ProfileAttribute::POSITION->values())
                ->merge(collect($this->rows)->pluck('visiblePositions')->flatten())->unique()->values()->all(),
            'previewUsers' => User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'nip', 'job_title', 'area']),
            'profileAttributes' => ProfileAttribute::cases(),
            'categories' => $service->categories(),
            'unmatchedOptions' => UnmatchedBehavior::cases(),
            'thumbnailPreview' => $thumbnailPreview,
            'preview' => $this->preview($service),
            'looksLikeShareUrl' => str_contains($this->embedUrl, '/reporting/') && ! str_contains($this->embedUrl, '/embed/'),
            ...$this->audienceOptions(),
        ])->title($this->dashboardId ? 'Edit dashboard' : 'New dashboard');
    }
}
