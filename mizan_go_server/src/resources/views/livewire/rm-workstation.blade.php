<div>
    <x-page-header title="RM Workstation" description="The bank's summary per person, shown in the app under their portfolio chart. Every sheet is a tab named after the sheet; column A is the sales code and column B the NIP, used when a line has no sales code. The other columns become the tab's table.">
        <x-slot:actions>
            @if ($canUpload)
                <a href="{{ route('customers.index') }}" wire:navigate class="btn-ghost"><x-icon name="users" class="h-4 w-4" /> Customer data</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    @if ($canUpload)
        <section class="card mb-5">
            <div class="card-head block">
                <h2 class="font-semibold">Upload the workbook</h2>
                <p class="text-xs text-ink-muted">An .xlsx with headers in row 1. It replaces all sheets in use. Text columns become the rows of each tab's table and number columns are added up.</p>
            </div>
            <form wire:submit="import" class="space-y-3 p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="btn-ghost cursor-pointer">
                        <x-icon name="list-check" class="h-4 w-4" />
                        {{ $file ? 'Change file' : 'Choose .xlsx' }}
                        <input type="file" wire:model="file" accept=".xlsx" class="sr-only">
                    </label>
                    @if ($file)
                        <span class="truncate text-xs text-ink-muted">{{ $file->getClientOriginalName() }}</span>
                    @endif
                    <span wire:loading wire:target="file" class="text-xs text-primary">Uploading...</span>
                    <button class="btn-primary ml-auto" wire:loading.attr="disabled" wire:target="file,import">
                        <span wire:loading.remove wire:target="import">Import</span>
                        <span wire:loading wire:target="import">Importing...</span>
                    </button>
                </div>
                @error('file') <p class="field-error">{{ $message }}</p> @enderror
            </form>
        </section>
    @endif

    <p class="mb-4 text-sm text-ink-muted">
        @if ($lastUpload)
            From {{ $lastUpload->filename }}, uploaded {{ $lastUpload->created_at->timezone($timezone)->format('j M Y, H:i') }}{{ $lastUpload->uploader ? ' by '.$lastUpload->uploader->name : '' }}.
        @else
            No workbook uploaded yet.
        @endif
    </p>

    @if ($unknown['codes'] || $unknown['nips'])
        @php $count = count($unknown['codes']) + count($unknown['nips']); @endphp
        <div class="mb-5 rounded-xl border border-warning/40 bg-warning-soft px-4 py-3 text-sm">
            <b>{{ $count }} {{ $count === 1 ? 'person matches' : 'people match' }} no user</b>, so nobody sees their lines.
            @if ($unknown['codes'])
                Sales codes: {{ collect($unknown['codes'])->take(15)->join(', ') }}{{ count($unknown['codes']) > 15 ? '…' : '' }}.
            @endif
            @if ($unknown['nips'])
                NIPs: {{ collect($unknown['nips'])->take(15)->join(', ') }}{{ count($unknown['nips']) > 15 ? '…' : '' }}.
            @endif
            Check the sales code or NIP in the workbook or on the user.
        </div>
    @endif

    <section class="card overflow-hidden">
        @if ($sheets->isNotEmpty())
            <div class="tab-bar" role="tablist" aria-label="Sheets">
                @foreach ($sheets as $s)
                    <x-tab wire:key="sheet-{{ $s->id }}" :active="$current?->id === $s->id" wire:click="show({{ $s->id }})">{{ $s->name }}</x-tab>
                @endforeach
            </div>
        @endif
        <div class="card-head">
            <div>
                <h2 class="font-semibold">{{ $current?->name ?? 'Data in use' }}</h2>
                <p class="text-xs text-ink-muted">{{ $lines ? number_format($lines->total()).' lines' : 'No sheets' }}</p>
            </div>
            <div class="relative w-full sm:w-72">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                <label for="wsearch" class="sr-only">Search</label>
                <input id="wsearch" type="search" wire:model.live.debounce.400ms="search" class="field pl-9" placeholder="Search sales code, NIP or name">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Sales code</th>
                        <th class="table-head">NIP</th>
                        <th class="table-head">RM</th>
                        @foreach ($columns as $c)
                            <th class="table-head {{ $c['kind'] === 'text' ? '' : 'text-right' }}">{{ $c['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lines ?? [] as $line)
                        @php
                            $cells = json_decode($line->cells, true);
                            $owner = $line->sales_code !== null ? ($owners['code:'.$line->sales_code] ?? null) : ($owners['nip:'.$line->nip] ?? null);
                        @endphp
                        <tr wire:key="line-{{ $line->id }}" class="table-row">
                            <td class="table-cell text-sm">{{ $line->sales_code }}</td>
                            <td class="table-cell text-sm {{ $line->sales_code !== null ? 'text-ink-faint' : '' }}">{{ $line->nip }}</td>
                            <td class="table-cell text-sm">
                                @if ($owner)
                                    {{ $owner }}
                                @else
                                    <span class="text-warning">No user</span>
                                @endif
                            </td>
                            @foreach ($columns as $i => $c)
                                @php $v = $cells[$i] ?? null; @endphp
                                @if ($c['kind'] === 'text')
                                    <td class="table-cell text-sm">{{ $v }}</td>
                                @else
                                    <td class="table-cell whitespace-nowrap text-right text-sm tabular-nums">{{ $v === null ? '' : ($c['kind'] === 'rupiah' ? 'Rp ' : '').number_format($v, floor($v) == $v ? 0 : 2, ',', '.') }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ 3 + count($columns) }}"><x-empty-state icon="list-check" title="No data yet" description="Upload the RM Workstation workbook; each sheet becomes a tab in the app." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($lines)
            {{ $lines->links() }}
        @endif
    </section>
</div>
