<div @if ($running) wire:poll.3s @endif>
    <x-page-header title="Customer data" description="The bank's export, one sheet per format, for the pop-up after a CIF. Each sheet you upload replaces that sheet's data.">
        <x-slot:actions>
            @if (auth()->user()->access()->has(\App\Access\Permission::WorkstationView))
                <a href="{{ route('rm-workstation') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> RM Workstation</a>
            @endif
            <a href="{{ route('customers.format') }}" wire:navigate class="btn-secondary"><x-icon name="list-check" class="h-4 w-4" /> Data format @if ($undecided) <span class="rounded-full bg-warning px-1.5 text-[10px] text-white">{{ $undecided }}</span> @endif</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    @if ($formats->isEmpty())
        <div class="card p-6">
            <x-empty-state icon="list-check" title="Set up the data format first" description="Upload the format file (column names in the first row, the possible values below) so the system knows how to read each sheet.">
                <a href="{{ route('customers.format') }}" wire:navigate class="btn-primary mt-4">Set up the format</a>
            </x-empty-state>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="card lg:col-span-2">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Upload data</h2>
                    <p class="text-xs text-ink-muted">An .xlsx workbook with the sheets {{ $formats->pluck('sheet')->join(', ', ' and ') }} (any of them), or one sheet as .csv. New columns and values are kept and listed so you can map them.</p>
                </div>
                <form wire:submit="upload" class="space-y-3 p-5">
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-line px-6 py-8 text-center text-sm text-ink-muted hover:bg-canvas">
                        <x-icon name="download" class="h-6 w-6" />
                        <span>{{ $file ? $file->getClientOriginalName() : 'Choose an .xlsx or .csv file, up to 100 MB' }}</span>
                        <input type="file" wire:model="file" accept=".xlsx,.csv" class="sr-only">
                    </label>
                    @if ($file && str_ends_with(mb_strtolower($file->getClientOriginalName()), '.csv'))
                        <div>
                            <label for="csrc" class="field-label">This CSV file is the sheet</label>
                            <select id="csrc" wire:model="csvSource" class="field">
                                <option value="">Choose</option>
                                @foreach ($formats as $f) <option value="{{ $f->source }}">{{ $f->sheet }} ({{ $f->label }})</option> @endforeach
                            </select>
                        </div>
                    @endif
                    <p wire:loading wire:target="file" class="text-sm text-primary">Sending the file…</p>
                    @error('file') <p class="field-error">{{ $message }}</p> @enderror
                    <div class="flex justify-end">
                        <button class="btn-primary" wire:loading.attr="disabled" wire:target="file,upload" @disabled(! $file || $running)>Upload</button>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Uploads</h2>
                    <p class="text-xs text-ink-muted">
                        @foreach ($formats as $f) {{ $f->label }} {{ number_format($accounts[$f->source] ?? 0) }} accounts{{ $loop->last ? '' : ' · ' }} @endforeach
                    </p>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($uploads as $u)
                        <li wire:key="u-{{ $u->id }}" class="space-y-1 px-5 py-3 text-sm">
                            <p class="flex items-center justify-between gap-2 font-medium">
                                <span class="truncate">{{ $u->filename }}</span>
                                @php($tone = ['queued' => 'bg-canvas text-ink-muted', 'processing' => 'bg-primary-soft text-primary', 'done' => 'bg-success-soft text-success', 'failed' => 'bg-danger-soft text-danger'][$u->status])
                                <span class="badge shrink-0 {{ $tone }}">{{ ['queued' => 'Waiting', 'processing' => 'Reading…', 'done' => 'Done', 'failed' => 'Failed'][$u->status] }}</span>
                            </p>
                            <p class="text-xs text-ink-faint">{{ $u->created_at->timezone($timezone)->format('j M Y, H:i') }}{{ $u->uploader ? ' · '.$u->uploader->name : '' }}</p>
                            @if ($u->status === 'done')
                                <p class="text-xs text-ink-muted">{{ number_format($u->row_count) }} accounts · {{ number_format($u->cif_count) }} customers</p>
                                @foreach ($u->report['sheets'] ?? [] as $s)
                                    @if ($s['new_columns'] || $s['new_values'])
                                        <p class="rounded-lg bg-warning-soft px-2 py-1 text-xs">
                                            {{ $s['sheet'] }}:
                                            @if ($s['new_columns']) new columns {{ implode(', ', $s['new_columns']) }}. @endif
                                            @foreach ($s['new_values'] as $col => $vals) New in {{ $col }}: {{ implode(', ', array_slice($vals, 0, 6)) }}{{ count($vals) > 6 ? '…' : '' }}. @endforeach
                                            <a href="{{ route('customers.format') }}" wire:navigate class="font-semibold text-primary">Map them</a>
                                        </p>
                                    @endif
                                @endforeach
                            @elseif ($u->status === 'failed')
                                <p class="text-xs text-danger">{{ $u->report['error'] ?? 'Failed.' }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-4 text-sm text-ink-muted">Nothing uploaded yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section class="card mt-5 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="font-semibold">Customers</h2>
                    <p class="text-xs text-ink-muted">{{ number_format($total) }} in the latest data. Open one to see the pop-up as its own sales see it.</p>
                </div>
                <div class="relative w-full sm:w-72">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                    <label for="csearch" class="sr-only">Search</label>
                    <input id="csearch" type="search" wire:model.live.debounce.400ms="search" class="field pl-9" placeholder="CIF, name or sales code">
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="table-head">CIF</th>
                            <th class="table-head">Name</th>
                            <th class="table-head">Branch</th>
                            <th class="table-head">Type</th>
                            <th class="table-head">Sales</th>
                            <th class="table-head">Products</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $c)
                            <tr wire:key="c-{{ $c->id }}" class="cursor-pointer table-row {{ $cif === $c->cif ? 'bg-primary-soft/40' : '' }}" wire:click="show('{{ $c->cif }}')">
                                <td class="table-cell font-mono text-sm">{{ $c->cif }}</td>
                                <td class="table-cell text-sm font-medium">{{ $c->name }}</td>
                                <td class="table-cell text-sm">{{ $c->branch?->name ?? $c->branch_code }} @if ($c->branch_code && ! $c->branch) <span class="badge ml-1 bg-warning-soft text-warning">Unknown code</span> @endif</td>
                                <td class="table-cell text-sm">{{ $c->kind?->label() }}</td>
                                <td class="table-cell text-sm">{{ implode(', ', $c->sales_codes ?? []) ?: '—' }}</td>
                                <td class="table-cell text-sm text-ink-muted">{{ collect($c->summary['sections'] ?? [])->map(fn ($s) => $s['label'].' '.count($s['rows']))->join(' · ') }}</td>
                            </tr>
                            @if ($opened && $opened->cif === $c->cif)
                                <tr wire:key="o-{{ $c->id }}" class="bg-canvas">
                                    <td colspan="6" class="px-5 py-4">
                                        <div class="max-w-md rounded-2xl bg-surface p-4 shadow-card">
                                            @include('livewire.customers.partials.customer-summary', ['customer' => $opened, 'amounts' => true, 'admin' => true])
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6"><x-empty-state icon="users" title="No customers yet" description="Upload the bank's export to fill this list." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $customers->links() }}
        </section>
    @endif
</div>
