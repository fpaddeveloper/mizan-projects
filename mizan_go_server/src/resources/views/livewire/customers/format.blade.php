@php
    use App\Customers\ColumnRole;
    use App\Customers\CustomerColumns;
    $undecided = fn ($cols) => collect($cols)->where('role', 'unmapped')->count();
@endphp
<div>
    <x-page-header title="Customer data format" description="How each sheet of the bank's export is read. Start from a format file: column names in the first row, the values a column can take in the rows below. Then say what each column means and where the pop-up shows it.">
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Customer data</a>
            @if ($formats->isNotEmpty())
                <a href="{{ route('customers.format-file') }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Download format file</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Read a format file</h2>
                    <p class="text-xs text-ink-muted">Each picked sheet becomes a format. For sheets already set up, the settings of known columns are kept and new values are added.</p>
                </div>
                <form wire:submit="uploadFormat" class="space-y-3 p-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="btn-ghost cursor-pointer">
                            <x-icon name="list-check" class="h-4 w-4" />
                            {{ $formatFile ? 'Change file' : 'Choose .xlsx' }}
                            <input type="file" wire:model="formatFile" accept=".xlsx" class="sr-only">
                        </label>
                        @if ($formatFile)
                            <span class="truncate text-xs text-ink-muted">{{ $formatFile->getClientOriginalName() }}</span>
                        @endif
                        <button class="btn-secondary" wire:loading.attr="disabled" wire:target="formatFile,uploadFormat" @disabled(! $formatFile)>Read file</button>
                    </div>
                    @if ($fileSheets)
                        <div class="flex flex-wrap gap-3 text-sm">
                            <span class="text-ink-muted">Sheets to read:</span>
                            @foreach ($fileSheets as $sheetName)
                                <label class="flex items-center gap-1.5"><input type="checkbox" wire:model="pickedSheets" value="{{ $sheetName }}"> {{ $sheetName }}</label>
                            @endforeach
                        </div>
                    @endif
                    @error('formatFile') <p class="field-error">{{ $message }}</p> @enderror
                </form>
            </section>

            @if ($formats->isNotEmpty() || $source !== '')
                <section class="card overflow-hidden">
                    @if ($formats->isNotEmpty())
                        <div class="tab-bar" role="tablist" aria-label="Sheets">
                            @foreach ($formats as $f)
                                <x-tab :active="$source === $f->source" wire:click="load('{{ $f->source }}')" :count="$undecided($f->columns)" alert="warning">{{ $f->sheet }} · {{ $f->label }}</x-tab>
                            @endforeach
                        </div>
                    @endif
                    @if ($source === '')
                        <p class="px-5 py-6 text-sm text-ink-muted">Pick a sheet above to set up its columns.</p>
                    @else
                    <div wire:key="fmt-{{ $source }}">
                    <div class="grid grid-cols-1 gap-3 border-b border-line p-5 sm:grid-cols-2">
                        <div>
                            <label for="fsheet" class="field-label">Sheet name in the file</label>
                            <input id="fsheet" wire:model="sheet" class="field">
                        </div>
                        <div>
                            <label for="flabel" class="field-label">Title in the pop-up</label>
                            <input id="flabel" wire:model="label" class="field" placeholder="Funding">
                        </div>
                    </div>

                    @if ($n = $undecided($columns))
                        <p class="border-b border-line bg-warning-soft px-5 py-2 text-sm">{{ $n }} {{ $n === 1 ? 'column is' : 'columns are' }} not decided yet. Sales don't see {{ $n === 1 ? 'it' : 'them' }} until you choose where {{ $n === 1 ? 'it goes' : 'they go' }}, or choose not to show {{ $n === 1 ? 'it' : 'them' }}.</p>
                    @endif

                    <ul class="divide-y divide-line">
                        @foreach ($columns as $i => $col)
                            @php($role = ColumnRole::tryFrom($col['role']))
                            <li wire:key="col-{{ $source }}-{{ $i }}" class="grid grid-cols-1 gap-3 px-5 py-3 md:grid-cols-12 md:items-start {{ $role === ColumnRole::Unmapped ? 'bg-warning-soft/40' : '' }}">
                                <div class="md:col-span-3">
                                    <p class="font-mono text-sm font-semibold">{{ $col['header'] }}</p>
                                    @if (! empty($col['new'])) <span class="badge bg-warning-soft text-warning">New in the last upload</span> @endif
                                    @if (! empty($col['missing']))
                                        <span class="badge bg-canvas text-ink-muted">Not in the last upload</span>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @isset($replacements[$i])
                                                <button type="button" wire:click="moveRole({{ $i }}, {{ $replacements[$i] }})" class="btn-secondary px-2 py-1 text-xs">Replaced by {{ $columns[$replacements[$i]]['header'] }}?</button>
                                            @endisset
                                            <button type="button" wire:click="removeColumn({{ $i }})" class="btn-ghost px-2 py-1 text-xs text-danger">Remove</button>
                                        </div>
                                    @endif
                                </div>
                                <div class="md:col-span-3">
                                    <label for="role-{{ $i }}" class="sr-only">Meaning of {{ $col['header'] }}</label>
                                    <select id="role-{{ $i }}" wire:model.live="columns.{{ $i }}.role" class="field">
                                        @foreach ($roles as $r) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="space-y-2 md:col-span-6">
                                    @if ($role === ColumnRole::Show)
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <div>
                                                <label for="lbl-{{ $i }}" class="sr-only">Label</label>
                                                <input id="lbl-{{ $i }}" wire:model="columns.{{ $i }}.label" class="field" placeholder="Label">
                                            </div>
                                            <div>
                                                <label for="plc-{{ $i }}" class="sr-only">Where</label>
                                                <select id="plc-{{ $i }}" wire:model.live="columns.{{ $i }}.place" class="field">
                                                    <option value="">Where?</option>
                                                    <option value="header">Top of the pop-up</option>
                                                    <option value="product">On each product row</option>
                                                    @foreach ($groups as $g) <option value="{{ $g->place() }}">Category: {{ $g->name }}</option> @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="agg-{{ $i }}" class="sr-only">Combine</label>
                                                <select id="agg-{{ $i }}" wire:model.live="columns.{{ $i }}.agg" class="field">
                                                    <option value="">Combine how?</option>
                                                    @foreach ($aggs as $k => $a) <option value="{{ $k }}">{{ $a }}</option> @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    @elseif ($role === ColumnRole::Unmapped)
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            @if (! empty($col['samples']))
                                                <span class="text-ink-muted">Values: <span class="font-mono">{{ implode(', ', array_slice($col['samples'], 0, 6)) }}</span></span>
                                            @endif
                                            @if ($idea = $suggestions[$i] ?? null)
                                                <button type="button" wire:click="useSuggestion({{ $i }})" class="btn-secondary px-2 py-1 text-xs">
                                                    Show {{ $idea['place'] === 'group' ? 'in "'.$idea['group'].'"' : ($idea['place'] === 'header' ? 'at the top' : 'on product rows') }} as "{{ $aggs[$idea['agg']] }}"
                                                </button>
                                            @endif
                                        </div>
                                    @elseif ($role === ColumnRole::Hidden)
                                        <p class="pt-2 text-xs text-ink-faint">Kept with each account, not shown.</p>
                                    @endif
                                    @if (CustomerColumns::takesOptions($col))
                                        @if ($col['options'])
                                            <details class="rounded-xl border border-line" @if (! empty($col['new']) || $role === ColumnRole::Product) open @endif>
                                                <summary class="cursor-pointer px-3 py-1.5 text-xs font-semibold text-ink-muted">{{ count($col['options']) }} values · labels{{ $role === ColumnRole::Product ? ' (empty hides it from the product name)' : '' }}</summary>
                                                <div class="grid grid-cols-1 gap-1.5 p-3 sm:grid-cols-2">
                                                    @foreach ($col['options'] as $j => $o)
                                                        <label class="flex items-center gap-2 text-xs">
                                                            <span class="w-24 shrink-0 truncate font-mono text-ink-muted" title="{{ $o }}">{{ $o }}</span>
                                                            <input wire:model="columns.{{ $i }}.label_list.{{ $j }}" class="field py-1 text-xs" placeholder="hidden">
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @else
                                            <p class="text-xs text-ink-faint">Its values are collected from the uploaded data when you save, then you can label them.</p>
                                        @endif
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="space-y-3 border-t border-line p-5">
                        @foreach ($problems as $p) <p class="field-error">{{ $p }}</p> @endforeach
                        @error('format') <p class="field-error">{{ $message }}</p> @enderror
                        @if ($gaps)
                            <ul class="space-y-1 rounded-xl bg-warning-soft px-3 py-2 text-xs">
                                @foreach ($gaps as $g) <li>{{ $g }}</li> @endforeach
                            </ul>
                        @endif
                        <div class="flex flex-wrap justify-between gap-2">
                            <button type="button" wire:click="remove" wire:confirm="Remove this format and the data uploaded for it?" class="btn-ghost text-danger">Remove sheet</button>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-ink-muted">Applies to the data already uploaded, no new upload needed.</span>
                                <button type="button" wire:click="save" wire:loading.attr="disabled" class="btn-primary" @disabled($problems)><x-icon name="save" class="h-4 w-4" /> Save and apply</button>
                            </div>
                        </div>
                    </div>
                    </div>
                    @endif
                </section>
            @endif
        </div>

        <div class="space-y-5">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Categories</h2>
                    <p class="text-xs text-ink-muted">Blocks of the pop-up you make, e.g. Layanan or Risiko. Columns of any sheet can be shown in one.</p>
                </div>
                @if ($groups->count() > 5)
                    <div class="border-b border-line px-4 py-2.5">
                        <label for="gsearch" class="sr-only">Find a category</label>
                        <input id="gsearch" type="search" wire:model.live.debounce.250ms="groupSearch" class="field py-1 text-sm" placeholder="Find a category ({{ $groups->count() }})">
                    </div>
                @endif
                <ul class="max-h-[32rem] divide-y divide-line overflow-y-auto">
                    @forelse ($shownGroups as $g)
                        @php($in = $members[$g->id] ?? [])
                        <li wire:key="g-{{ $g->id }}">
                            <button type="button" wire:click="toggleGroup({{ $g->id }})" class="flex w-full items-center gap-2 px-5 py-2.5 text-left hover:bg-canvas {{ $openGroup === $g->id ? 'bg-canvas' : '' }}">
                                <x-icon name="{{ $openGroup === $g->id ? 'chevron-down' : 'chevron-right' }}" class="h-4 w-4 shrink-0 text-ink-faint" />
                                <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $g->name }}</span>
                                <span class="badge {{ $in ? 'bg-primary-soft text-primary' : 'bg-warning-soft text-warning' }}">{{ $in ? count($in).' '.(count($in) === 1 ? 'column' : 'columns') : 'empty' }}</span>
                            </button>
                            @if ($openGroup === $g->id)
                                <div class="space-y-2 bg-canvas/50 px-5 pb-4 pt-1">
                                    <div class="flex items-center gap-1.5">
                                        <label for="gn-{{ $g->id }}" class="sr-only">Name</label>
                                        <input id="gn-{{ $g->id }}" wire:model="groupNames.{{ $g->id }}" wire:keydown.enter="renameGroup({{ $g->id }})" wire:blur="renameGroup({{ $g->id }})" class="field py-1 text-sm">
                                        <button type="button" wire:click="shiftGroup({{ $g->id }}, -1)" class="rounded-lg p-1 text-ink-faint hover:text-ink" aria-label="Move up"><x-icon name="chevron-up" class="h-4 w-4" /></button>
                                        <button type="button" wire:click="shiftGroup({{ $g->id }}, 1)" class="rounded-lg p-1 text-ink-faint hover:text-ink" aria-label="Move down"><x-icon name="chevron-down" class="h-4 w-4" /></button>
                                        <button type="button" wire:click="removeGroup({{ $g->id }})" wire:confirm="Remove the category &quot;{{ $g->name }}&quot;? Its columns go back to not decided yet." class="rounded-lg p-1 text-ink-faint hover:text-danger" aria-label="Remove"><x-icon name="trash" class="h-4 w-4" /></button>
                                    </div>
                                    @forelse ($in as $m)
                                        <div wire:key="m-{{ $g->id }}-{{ $m['source'] }}-{{ $m['header'] }}" class="flex items-center justify-between gap-2 rounded-lg bg-surface px-2.5 py-1.5 text-xs">
                                            <span class="min-w-0">
                                                <span class="font-semibold">{{ $m['label'] }}</span>
                                                <span class="text-ink-muted">· {{ $m['sheet'] }} {{ $m['header'] }} · {{ $aggs[$m['agg']] ?? $m['agg'] }}</span>
                                                @unless ($m['filled']) <span class="block text-warning">No values in the uploaded data, so nothing shows yet.</span> @endunless
                                            </span>
                                            <button type="button" wire:click="takeOut('{{ $m['source'] }}', '{{ $m['header'] }}')" class="shrink-0 text-ink-faint hover:text-danger" aria-label="Take {{ $m['label'] }} out"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                                        </div>
                                    @empty
                                        <p class="text-xs text-ink-muted">Empty: add a column below. An empty category doesn't show in the pop-up.</p>
                                    @endforelse
                                    <form wire:submit="addToGroup({{ $g->id }})" class="grid grid-cols-1 gap-1.5">
                                        <label for="ac-{{ $g->id }}" class="sr-only">Column to add</label>
                                        <select id="ac-{{ $g->id }}" wire:model.live="addColumn.{{ $g->id }}" class="field py-1 text-xs">
                                            <option value="">Add a column…</option>
                                            @foreach ($candidates as $c) <option value="{{ $c['value'] }}">{{ $c['label'] }}</option> @endforeach
                                        </select>
                                        @if (! empty($addColumn[$g->id]))
                                            <div class="flex gap-1.5">
                                                <label for="aa-{{ $g->id }}" class="sr-only">Combine</label>
                                                <select id="aa-{{ $g->id }}" wire:model="addAgg.{{ $g->id }}" class="field py-1 text-xs">
                                                    <option value="">Combine how?</option>
                                                    @foreach ($aggs as $k => $a) <option value="{{ $k }}">{{ $a }}</option> @endforeach
                                                </select>
                                                <button class="btn-secondary shrink-0 px-3 py-1 text-xs"><x-icon name="plus" class="h-3.5 w-3.5" /> Add</button>
                                            </div>
                                        @endif
                                        @error("group.$g->id") <p class="field-error">{{ $message }}</p> @enderror
                                    </form>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-3 text-sm text-ink-muted">{{ $groups->isEmpty() ? 'No categories yet. Make one, then add columns of any sheet to it.' : 'No category matches.' }}</li>
                    @endforelse
                </ul>
                <form wire:submit="addGroup" class="flex gap-2 border-t border-line p-4">
                    <label for="ng" class="sr-only">New category</label>
                    <input id="ng" wire:model="newGroup" class="field" placeholder="New category, e.g. Layanan">
                    <button class="btn-secondary shrink-0"><x-icon name="plus" class="h-4 w-4" /> Add</button>
                </form>
                @error('newGroup') <p class="field-error px-4 pb-3">{{ $message }}</p> @enderror
                @error('groups') <p class="field-error px-4 pb-3">{{ $message }}</p> @enderror
            </section>

            <section class="card h-fit xl:sticky xl:top-5">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Pop-up preview</h2>
                    <p class="text-xs text-ink-muted">As the customer's own sales see it, with the saved format. The dashed block is for admins only.</p>
                </div>
                <div class="space-y-3 p-5">
                    <label for="pcif" class="sr-only">CIF</label>
                    <input id="pcif" wire:model.live.debounce.400ms="previewCif" class="field" placeholder="CIF, or leave empty for an example">
                    @if ($preview)
                        @include('livewire.customers.partials.customer-summary', ['customer' => $preview, 'amounts' => true, 'admin' => true])
                    @else
                        <p class="text-sm text-ink-muted">No customer data yet.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
