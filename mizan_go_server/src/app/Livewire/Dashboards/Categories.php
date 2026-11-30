<?php

namespace App\Livewire\Dashboards;

use App\Dashboard\CategoryColor;
use App\Dashboard\CategoryIcon;
use App\Dashboard\DashboardService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The categories on the app's Dashboard tab: their names, icons, colors and order. Admins can add a category before
 * any dashboard uses it, rename one (its dashboards follow) or remove one (its dashboards become uncategorized).
 * The app only shows categories that have dashboards for that person.
 */
#[Title('Dashboard categories')]
class Categories extends Component
{
    public array $rows = [];

    public string $newName = '';

    public string $newIcon = 'barchart';

    public string $newColor = 'blue';

    public function mount(DashboardService $service): void
    {
        $this->load($service);
    }

    private function load(DashboardService $service): void
    {
        $this->rows = array_map(fn (array $row) => [
            'name' => $row['name'],
            'original' => $row['name'],
            'icon' => $row['icon']->value,
            'color' => $row['color']->value,
            'count' => $row['count'],
            'saved' => $row['saved'],
        ], $service->adminCategories());
    }

    public function updatedNewName(string $value): void
    {
        if (trim($value) !== '') {
            $this->newIcon = CategoryIcon::guess($value)->value;
            $this->newColor = CategoryColor::guess($value)->value;
        }
    }

    public function add(DashboardService $service): void
    {
        $this->newName = trim($this->newName);
        $taken = array_map('mb_strtolower', array_column($this->rows, 'original'));
        $this->validate([
            'newName' => ['required', 'string', 'max:50', fn ($a, $v, $fail) => in_array(mb_strtolower($v), $taken, true) ? $fail('That category already exists.') : null],
            'newIcon' => ['required', Rule::enum(CategoryIcon::class)],
            'newColor' => ['required', Rule::enum(CategoryColor::class)],
        ], [], ['newName' => 'name']);

        $service->saveCategory($this->newName, CategoryIcon::from($this->newIcon), CategoryColor::from($this->newColor), count($this->rows));
        session()->flash('success', "Category {$this->newName} added. Pick it in a dashboard's Category field.");
        $this->reset('newName', 'newIcon', 'newColor');
        $this->load($service);
    }

    public function moveUp(int $index): void
    {
        if ($index > 0) {
            [$this->rows[$index - 1], $this->rows[$index]] = [$this->rows[$index], $this->rows[$index - 1]];
        }
    }

    public function moveDown(int $index): void
    {
        if ($index < count($this->rows) - 1) {
            [$this->rows[$index + 1], $this->rows[$index]] = [$this->rows[$index], $this->rows[$index + 1]];
        }
    }

    public function remove(int $index, DashboardService $service): void
    {
        $row = $this->rows[$index] ?? null;
        if (! $row) {
            return;
        }
        $service->deleteCategory($row['original']);
        session()->flash('success', $row['count'] > 0
            ? "Category {$row['original']} removed. Its {$row['count']} dashboard(s) are now uncategorized."
            : "Category {$row['original']} removed.");
        $this->load($service);
    }

    public function save(DashboardService $service): void
    {
        foreach ($this->rows as $i => $row) {
            $this->rows[$i]['name'] = trim($row['name']);
        }
        $this->validate([
            'rows.*.name' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'rows.*.icon' => ['required', Rule::enum(CategoryIcon::class)],
            'rows.*.color' => ['required', Rule::enum(CategoryColor::class)],
        ], ['rows.*.name.distinct' => 'Two categories have this name.'], ['rows.*.name' => 'name']);

        foreach (array_values($this->rows) as $i => $row) {
            if ($row['name'] !== $row['original']) {
                $service->renameCategory($row['original'], $row['name']);
            }
            $service->saveCategory($row['name'], CategoryIcon::from($row['icon']), CategoryColor::from($row['color']), $i);
        }
        $this->load($service);
        session()->flash('success', 'Categories saved.');
    }

    public function render()
    {
        return view('livewire.dashboards.categories', [
            'icons' => CategoryIcon::cases(),
            'colors' => CategoryColor::cases(),
        ]);
    }
}
