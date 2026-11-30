<div wire:poll.10s.visible>
    <x-page-header title="Race Data" description="Upload the monthly Position and Acquisition reports that rank people in the app's Race tab. Choose whether an upload replaces whole months or only updates the people in the file." />

    <x-flash />

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        @foreach ($metrics as $metric)
            @php
                $field = $metric === \App\Race\RaceMetric::Position ? 'positionFile' : 'acquisitionFile';
                $stats = $summary[$metric->value];
                $problems = $problems[$metric->value] ?? [];
            @endphp
            <div wire:key="metric-{{ $metric->value }}" class="card">
                <div class="flex items-center gap-3 border-b border-line px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $metric->label() }}</p>
                        <p class="text-xs text-ink-muted">
                            @if ($stats->rows_count)
                                {{ number_format($stats->people) }} people · {{ number_format($stats->rows_count) }} rows ·
                                {{ \Illuminate\Support\Carbon::parse($stats->first_date)->format('M Y') }} – {{ \Illuminate\Support\Carbon::parse($stats->last_date)->format('M Y') }}
                            @else
                                No data yet
                            @endif
                        </p>
                    </div>
                </div>

                <form wire:submit="importCsv('{{ $metric->value }}')" class="space-y-4 px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="btn-ghost cursor-pointer">
                            <x-icon name="list-check" class="h-4 w-4" />
                            {{ $this->{$field} ? 'Change file' : 'Choose CSV' }}
                            <input type="file" wire:model="{{ $field }}" accept=".csv,text/csv,text/plain" class="sr-only">
                        </label>
                        <span wire:loading wire:target="{{ $field }}" class="text-xs text-primary">Uploading...</span>
                        @if ($this->{$field})
                            <span class="truncate text-xs text-ink-muted">{{ $this->{$field}->getClientOriginalName() }}</span>
                        @endif
                        {{-- Two separate buttons: mixing @disabled with wire:loading.attr made Livewire
                             restore the old disabled state after an upload finished. --}}
                        @if ($this->{$field})
                            <button type="submit" wire:key="import-{{ $metric->value }}-ready" class="btn-primary ml-auto"
                                wire:loading.attr="disabled" wire:target="importCsv('{{ $metric->value }}'), {{ $field }}">
                                <span wire:loading.remove wire:target="importCsv('{{ $metric->value }}')">Import</span>
                                <span wire:loading wire:target="importCsv('{{ $metric->value }}')">Importing...</span>
                            </button>
                        @else
                            <button type="button" wire:key="import-{{ $metric->value }}-empty" class="btn-primary ml-auto" disabled>Import</button>
                        @endif
                    </div>
                    @error($field) <p class="field-error">{{ $message }}</p> @enderror

                    <fieldset class="space-y-2">
                        <legend class="mb-2 text-xs font-medium text-ink-muted">When a month already has data</legend>
                        @foreach ($importModes as $mode)
                            <label wire:key="mode-{{ $metric->value }}-{{ $mode->value }}" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line px-3 py-2.5 has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                <input type="radio" wire:model="modes.{{ $metric->value }}" value="{{ $mode->value }}" @checked(($modes[$metric->value] ?? null) === $mode->value) class="mt-0.5 h-4 w-4 accent-primary">
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium">{{ $mode->label() }}</span>
                                    <span class="block text-xs text-ink-muted">{{ $mode->hint() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error("modes.{$metric->value}") <p class="field-error">{{ $message }}</p> @enderror

                    @if ($problems)
                        <div class="rounded-lg border border-danger bg-danger-soft px-4 py-3 text-sm text-danger-text" role="alert">
                            <p class="font-medium">{{ $problems[0] }}</p>
                            @if (count($problems) > 1)
                                <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs">
                                    @foreach (array_slice($problems, 1) as $problem)
                                        <li>{{ $problem }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    <p class="text-xs text-ink-faint">
                        Columns: <span class="font-semibold">id, Date, marketing_name, {{ $metric->csvColumn() }}, Sales Name, Jabatan, Kode Jabatan</span>.
                        Dates like 12/31/2025. Rows without a sales code (NULL) or a Sales Name are skipped.
                        Volume is in Rupiah, saved as written.
                    </p>
                </form>
            </div>
        @endforeach
    </div>

    <div class="card mt-5 overflow-hidden">
        <div class="card-head">
            <h2 class="font-semibold">Recent uploads</h2>
        </div>
        @if ($uploads->isEmpty())
            <x-empty-state icon="list-check" title="No uploads yet" description="Upload a Position or Acquisition CSV above." />
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="table-head">Data</th>
                            <th class="table-head">File</th>
                            <th class="table-head">Mode</th>
                            <th class="table-head text-right">Rows</th>
                            <th class="table-head">Months</th>
                            <th class="table-head">By</th>
                            <th class="table-head">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($uploads as $upload)
                            <tr wire:key="upload-{{ $upload->id }}" class="table-row">
                                <td class="table-cell font-semibold">{{ $upload->metric->label() }}</td>
                                <td class="table-cell max-w-56 truncate text-ink-muted" title="{{ $upload->filename }}">{{ $upload->filename }}</td>
                                <td class="table-cell text-ink-muted">{{ $upload->mode->label() }}</td>
                                <td class="table-cell text-right tabular-nums">{{ number_format($upload->rows_imported) }}</td>
                                <td class="table-cell whitespace-nowrap text-ink-muted">{{ $upload->first_date?->format('M Y') }} – {{ $upload->last_date?->format('M Y') }}</td>
                                <td class="table-cell text-ink-muted">{{ $upload->uploader?->name ?? '—' }}</td>
                                <td class="table-cell whitespace-nowrap text-ink-muted" title="{{ $upload->created_at }}">{{ $upload->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
