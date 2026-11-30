<?php

namespace App\Livewire\Customers;

use App\Customers\ColumnRole;
use App\Customers\CustomerColumns;
use App\Customers\CustomerDataImporter;
use App\Customers\CustomerFormats;
use App\Customers\CustomerSummaries;
use App\Imports\XlsxReader;
use App\Models\Customer;
use App\Models\CustomerFormat;
use App\Models\CustomerGroup;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * How each sheet of the customer data is read: what every column means, how numbers are combined,
 * and the labels of the values. Saving rebuilds the customers from the data already uploaded, so a change shows without a new upload.
 */
#[Title('Customer Data Format')]
class FormatEditor extends Component
{
    use WithFileUploads;

    #[Url(except: '')]
    public string $source = '';

    public string $label = '';

    public string $sheet = '';

    public array $columns = [];

    public $formatFile = null;

    /** Sheets found in the chosen format file, and the ones to read */
    public array $fileSheets = [];

    public array $pickedSheets = [];

    public string $newGroup = '';

    /** Category id => name, edited in place */
    public array $groupNames = [];

    /** The one category opened in the card */
    public ?int $openGroup = null;

    public string $groupSearch = '';

    /** Category id => "source|header" to add, and how to combine it */
    public array $addColumn = [];

    public array $addAgg = [];

    public string $previewCif = '';

    public function mount(): void
    {
        $this->load($this->source ?: (string) CustomerFormat::orderBy('position')->value('source'));
    }

    public function load(string $source): void
    {
        $format = CustomerFormat::where('source', $source)->first();
        $this->source = $format?->source ?? '';
        $this->label = $format?->label ?? '';
        $this->sheet = $format?->sheet ?? '';
        // Labels by position: values like "non digi" or "Bank @ Work" can't be keys in a Livewire path
        $this->columns = array_map(fn (array $c) => $c + ['label_list' => array_map(fn ($o) => (string) ($c['labels'][$o] ?? ''), $c['options'])], $format?->columns ?? []);
        $this->resetErrorBag();
    }

    /** Lists the sheets of the chosen file; fee based sheets are left out unless picked. */
    public function updatedFormatFile(): void
    {
        $this->resetErrorBag();
        try {
            $this->fileSheets = XlsxReader::open($this->formatFile->getRealPath())->sheetNames();
        } catch (RuntimeException $e) {
            $this->fileSheets = [];
            $this->addError('formatFile', $e->getMessage());

            return;
        }
        $this->pickedSheets = array_values(array_filter($this->fileSheets, fn ($s) => ! in_array(CustomerColumns::key($s), ['fbi', 'feebased', 'feebasedincome'], true)));
    }

    public function uploadFormat(CustomerFormats $formats): void
    {
        $this->resetErrorBag();
        $this->validate(['formatFile' => ['required', 'file', 'max:10240', 'extensions:xlsx']], [
            'formatFile.required' => 'Choose the format file first.',
            'formatFile.extensions' => 'The format file must be .xlsx.',
        ]);
        try {
            if ($this->fileSheets && $this->pickedSheets === []) {
                throw new RuntimeException('Pick at least one sheet.');
            }
            $made = $formats->fromWorkbook($this->formatFile->getRealPath(), auth()->user(), $this->fileSheets ? $this->pickedSheets : null);
        } catch (RuntimeException $e) {
            $this->addError('formatFile', $e->getMessage());

            return;
        }
        $this->formatFile = null;
        $this->fileSheets = $this->pickedSheets = [];
        $this->load($made[0]->source);
        session()->flash('success', 'Read '.count($made).' '.(count($made) === 1 ? 'sheet' : 'sheets').': '.collect($made)->pluck('sheet')->join(', ').'. Check each column below.');
    }

    public function addGroup(CustomerFormats $formats): void
    {
        $this->resetErrorBag();
        try {
            $this->openGroup = $formats->addGroup($this->newGroup)->id;
            $this->groupSearch = '';
        } catch (RuntimeException $e) {
            $this->addError('newGroup', $e->getMessage());

            return;
        }
        $this->newGroup = '';
    }

    public function toggleGroup(int $id): void
    {
        $this->openGroup = $this->openGroup === $id ? null : $id;
        $this->resetErrorBag();
    }

    public function renameGroup(int $id): void
    {
        $this->resetErrorBag();
        $group = CustomerGroup::findOrFail($id);
        $name = mb_substr(trim((string) ($this->groupNames[$id] ?? '')), 0, 60);
        if ($name === '' || CustomerGroup::whereKeyNot($id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            $this->addError('groups', $name === '' ? 'A category needs a name.' : "There is already a category \"$name\".");

            return;
        }
        $group->update(['name' => $name]);
        $this->rebuild();
    }

    public function shiftGroup(int $id, int $by): void
    {
        $groups = CustomerGroup::orderBy('position')->orderBy('id')->get()->values();
        $i = $groups->search(fn ($g) => $g->id === $id);
        $j = $i + $by;
        if ($i === false || ! isset($groups[$j])) {
            return;
        }
        [$groups[$i], $groups[$j]] = [$groups[$j], $groups[$i]];
        foreach ($groups as $pos => $g) {
            $g->update(['position' => $pos]);
        }
        $this->rebuild();
    }

    public function removeGroup(int $id, CustomerFormats $formats): void
    {
        $formats->removeGroup(CustomerGroup::findOrFail($id));
        $this->rebuild();
        $this->load($this->source);
        session()->flash('success', 'Category removed. Its columns are back to "not decided yet".');
    }

    /** Adds a column of any sheet to a category, saved and shown right away. */
    public function addToGroup(int $id, CustomerFormats $formats, CustomerDataImporter $importer): void
    {
        $this->resetErrorBag();
        $group = CustomerGroup::findOrFail($id);
        [$source, $header] = array_pad(explode('|', (string) ($this->addColumn[$id] ?? ''), 2), 2, '');
        $agg = (string) ($this->addAgg[$id] ?? '');
        if ($header === '' || ! isset(CustomerColumns::AGGS[$agg])) {
            $this->addError("group.$id", 'Choose a column and how to combine it.');

            return;
        }
        $this->place($formats, $importer, $source, $header, $group->place(), $agg, "group.$id");
        unset($this->addColumn[$id], $this->addAgg[$id]);
    }

    /** Takes a column out of its category, back to "not decided yet". */
    public function takeOut(string $source, string $header, CustomerFormats $formats, CustomerDataImporter $importer): void
    {
        $this->place($formats, $importer, $source, $header, null, null, 'groups');
    }

    /** Fills the combining when a column is picked, from its values. */
    public function updatedAddColumn($value, $key): void
    {
        [$source, $header] = array_pad(explode('|', (string) $value, 2), 2, '');
        $col = collect(CustomerFormat::where('source', $source)->value('columns') ?? [])->firstWhere('header', $header);
        if ($col) {
            $this->addAgg[$key] = $col['agg'] ?? CustomerColumns::suggest($col)['agg'];
        }
    }

    private function place(CustomerFormats $formats, CustomerDataImporter $importer, string $source, string $header, ?string $place, ?string $agg, string $errorKey): void
    {
        try {
            DB::transaction(function () use ($formats, $importer, $source, $header, $place, $agg) {
                $format = $formats->placeColumn($source, $header, $place, $agg, auth()->user());
                $importer->refresh($format);
                app(CustomerSummaries::class)->rebuild();
            });
        } catch (RuntimeException $e) {
            $this->addError($errorKey, $e->getMessage());

            return;
        }
        // Keep unsaved edits of the open sheet, apart from the column just placed
        if ($source === $this->source) {
            $saved = collect(CustomerFormat::where('source', $source)->value('columns'))->firstWhere('header', $header);
            foreach ($this->columns as $i => $c) {
                if ($c['header'] === $header && $saved) {
                    $this->columns[$i] = $saved + ['label_list' => array_map(fn ($o) => (string) ($saved['labels'][$o] ?? ''), $saved['options'])];
                }
            }
        }
    }

    /** Applies the suggestion for an undecided column, making its category when needed. */
    public function useSuggestion(int $i, CustomerFormats $formats): void
    {
        if (! isset($this->columns[$i])) {
            return;
        }
        $idea = CustomerColumns::suggest($this->columns[$i]);
        $place = $idea['place'];
        if ($place === 'group') {
            $group = CustomerGroup::whereRaw('lower(name) = ?', [mb_strtolower($idea['group'])])->first() ?? $formats->addGroup($idea['group']);
            $place = $group->place();
        }
        $this->columns[$i]['role'] = ColumnRole::Show->value;
        $this->columns[$i]['place'] = $place;
        $this->columns[$i]['agg'] = $idea['agg'];
    }

    /** Drops a column from the mapping; its cells stay in the uploaded data. Saved with Save and apply. */
    public function removeColumn(int $i): void
    {
        unset($this->columns[$i]);
        $this->columns = array_values($this->columns);
    }

    /**
     * Gives a column the role, label, combining and value labels of another one (usually a renamed
     * header taking over from the old name), and leaves the old one as "don't show".
     */
    public function moveRole(int $from, int $to): void
    {
        if (! isset($this->columns[$from], $this->columns[$to]) || $from === $to) {
            return;
        }
        $old = $this->columns[$from];
        $new = $this->columns[$to];
        $new['role'] = $old['role'];
        $new['label'] = $old['label'] === $old['header'] ? $new['header'] : $old['label'];
        $new['agg'] = $old['agg'] ?? null;
        foreach ($old['options'] as $j => $option) {
            if (! in_array(CustomerColumns::key($option), array_map(fn ($o) => CustomerColumns::key($o), $new['options']), true)) {
                $new['options'][] = $option;
                $new['label_list'][] = $old['label_list'][$j] ?? '';
            }
        }
        $new['place'] = $old['place'] ?? null;
        $old['role'] = ColumnRole::Hidden->value;
        $old['place'] = null;
        $old['agg'] = null;
        $this->columns[$to] = $new;
        $this->columns[$from] = $old;
    }

    public function save(CustomerFormats $formats, CustomerDataImporter $importer, CustomerSummaries $summaries): void
    {
        $this->resetErrorBag();
        $format = CustomerFormat::where('source', $this->source)->firstOrFail();
        try {
            DB::transaction(function () use ($formats, $importer, $format, $summaries) {
                $columns = array_map(function (array $c) {
                    $c['labels'] = array_combine($c['options'], array_map(fn ($i) => (string) ($c['label_list'][$i] ?? ''), array_keys($c['options']))) ?: [];
                    unset($c['label_list']);

                    return $c;
                }, $this->columns);
                $formats->save($format, ['label' => $this->label, 'sheet' => $this->sheet, 'columns' => $columns], auth()->user());
                $importer->refresh($format->fresh());
                $summaries->rebuild();
            });
        } catch (RuntimeException $e) {
            $this->addError('format', $e->getMessage());

            return;
        }
        $this->load($format->source);
        session()->flash('success', 'Saved. The pop-up uses it now.');
    }

    public function remove(): void
    {
        $format = CustomerFormat::where('source', $this->source)->firstOrFail();
        DB::transaction(function () use ($format) {
            DB::table('customer_accounts')->where('source', $format->source)->delete();
            $format->delete();
            app(CustomerSummaries::class)->rebuild();
        });
        $this->load((string) CustomerFormat::orderBy('position')->value('source'));
        session()->flash('success', "\"{$format->sheet}\" is removed, with its data.");
    }

    private function rebuild(): void
    {
        DB::transaction(function () {
            app(CustomerSummaries::class)->rebuild();
        });
    }

    public function render()
    {
        $groups = CustomerGroup::orderBy('position')->orderBy('id')->get();
        foreach ($groups as $g) {
            $this->groupNames[$g->id] ??= $g->name;
        }

        $preview = trim($this->previewCif) !== ''
            ? Customer::with('branch:id,name')->where('cif', Customer::normalizeCif($this->previewCif))->first()
            : Customer::with('branch:id,name')->whereNotNull('summary')->orderBy('id')->first();

        return view('livewire.customers.format', [
            'formats' => CustomerFormat::orderBy('position')->get(),
            'roles' => ColumnRole::cases(),
            'aggs' => CustomerColumns::AGGS,
            'problems' => $this->columns ? CustomerColumns::problems($this->columns, $groups->pluck('id')->all()) : [],
            'groups' => $groups,
            'shownGroups' => trim($this->groupSearch) === '' ? $groups : $groups->filter(fn ($g) => str_contains(mb_strtolower($g->name), mb_strtolower(trim($this->groupSearch)))),
            'members' => $this->members(),
            'candidates' => $this->candidates(),
            'suggestions' => array_map(fn ($c) => $c['role'] === ColumnRole::Unmapped->value ? CustomerColumns::suggest($c) : null, $this->columns),
            'gaps' => $this->columns ? CustomerColumns::gaps($this->columns) : [],
            'preview' => $preview,
            'replacements' => $this->replacements(),
        ]);
    }

    /**
     * Columns of every sheet in each category: id => list of {source, sheet, header, label, agg}.
     *
     * @return array<int, list<array>>
     */
    private function members(): array
    {
        $out = [];
        foreach (CustomerFormat::orderBy('position')->get() as $f) {
            foreach ($f->columns as $c) {
                if ($c['role'] === ColumnRole::Show->value && str_starts_with((string) ($c['place'] ?? ''), 'group:')) {
                    // Cells are stored by header in JSON; an empty cell is not stored at all
                    $filled = DB::table('customer_accounts')->where('source', $f->source)
                        ->whereRaw('CAST(data AS TEXT) LIKE ?', ['%'.json_encode($c['header'], JSON_UNESCAPED_UNICODE).':%'])->exists();
                    $out[(int) substr($c['place'], 6)][] = ['source' => $f->source, 'sheet' => $f->sheet, 'header' => $c['header'], 'label' => $c['label'], 'agg' => $c['agg'], 'filled' => $filled];
                }
            }
        }

        return $out;
    }

    /**
     * Columns that can go into a category: shown, undecided or hidden ones of every sheet.
     *
     * @return list<array{value: string, label: string}>
     */
    private function candidates(): array
    {
        $out = [];
        foreach (CustomerFormat::orderBy('position')->get() as $f) {
            foreach ($f->columns as $c) {
                if (in_array($c['role'], [ColumnRole::Show->value, ColumnRole::Unmapped->value, ColumnRole::Hidden->value], true)) {
                    $where = match (true) {
                        $c['role'] === ColumnRole::Unmapped->value => 'not decided',
                        $c['role'] === ColumnRole::Hidden->value => 'not shown',
                        default => 'shown',
                    };
                    $out[] = ['value' => $f->source.'|'.$c['header'], 'label' => "{$f->sheet} · {$c['header']} ($where)"];
                }
            }
        }

        return $out;
    }

    /**
     * For a mapped column missing from the last upload, the new column whose name looks most like
     * it, e.g. amount_ori → amount_original. Column index => index of the suggestion.
     *
     * @return array<int, int>
     */
    private function replacements(): array
    {
        $out = [];
        $taken = [];
        foreach ($this->columns as $i => $col) {
            if (empty($col['missing']) || in_array($col['role'], [ColumnRole::Hidden->value, ColumnRole::Unmapped->value], true)) {
                continue;
            }
            $best = null;
            $score = 0;
            foreach ($this->columns as $j => $other) {
                if ($j === $i || ! empty($other['missing']) || $other['role'] !== ColumnRole::Unmapped->value || isset($taken[$j])) {
                    continue;
                }
                $a = CustomerColumns::key($col['header']);
                $b = CustomerColumns::key($other['header']);
                similar_text($a, $b, $pct);
                if ($a !== '' && $b !== '' && (str_contains($a, $b) || str_contains($b, $a))) {
                    $pct = max($pct, 80);
                }
                if ($pct > $score) {
                    [$best, $score] = [$j, $pct];
                }
            }
            if ($best !== null && $score >= 60) {
                $out[$i] = $best;
                $taken[$best] = true;
            }
        }

        return $out;
    }
}
