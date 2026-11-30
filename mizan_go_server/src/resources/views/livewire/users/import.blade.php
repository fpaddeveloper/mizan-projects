<div>
    <x-page-header title="Import Employees" description="Upload the HR employee file (Emp ID, Full Name, Position, Divisi, Office); the template shows the columns and the branch names Office can use. New people become users without a login until they sign up; changes to position, division and office are copied.">
        <x-slot:actions>
            <button type="button" wire:click="template" class="btn-ghost"><x-icon name="list-check" class="h-4 w-4" /> Download template</button>
            <a href="{{ route('users.index') }}" wire:navigate class="btn-ghost">Back to users</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card mb-5">
        <div class="flex flex-wrap items-center gap-3 px-5 py-4">
            <label class="btn-ghost cursor-pointer">
                <x-icon name="list-check" class="h-4 w-4" />
                {{ $plan ? 'Choose another file' : 'Choose .xlsx file' }}
                <input type="file" wire:model="file" accept=".xlsx" class="sr-only">
            </label>
            <span wire:loading wire:target="file" class="text-xs text-primary">Reading...</span>
            @if ($fileName)
                <span class="truncate text-sm text-ink-muted">{{ $fileName }}</span>
                <button type="button" wire:click="cancel" class="btn-ghost ml-auto text-xs">Cancel</button>
            @endif
        </div>
        @error('file') <p class="field-error px-5 pb-4">{{ $message }}</p> @enderror
    </div>

    @if ($plan)
        @php $s = $plan->summary(); @endphp
        <div class="mb-5 grid grid-cols-3 gap-3">
            @foreach (['added' => 'New', 'changed' => 'Changed', 'unchanged' => 'Up to date'] as $key => $label)
                <div class="card px-5 py-4">
                    <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ number_format($s[$key]) }}</p>
                </div>
            @endforeach
        </div>

        @if ($plan->problems)
            <div class="mb-5 rounded-lg border border-warning bg-warning-soft px-4 py-3 text-sm text-warning" role="alert">
                <p class="font-medium">{{ count($plan->problems) }} rows are left out</p>
                <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach (array_slice($plan->problems, 0, 20) as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($plan->unknownOffices)
            <div class="card mb-5">
                <div class="border-b border-line px-5 py-4">
                    <p class="font-semibold">Offices that match no branch</p>
                    <p class="text-xs text-ink-muted">Pick the branch once; the next file uses the same choice. People left without one get no branch.</p>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($plan->unknownOffices as $office => $count)
                        <div wire:key="office-{{ md5($office) }}" class="flex flex-col gap-2 px-5 py-3 lg:flex-row lg:items-center">
                            <p class="flex-1 text-sm"><span class="font-medium">{{ $office }}</span> <span class="text-xs text-ink-muted">· {{ $count }} people</span></p>
                            <select wire:model.live="offices.{{ md5($office) }}" class="field lg:w-80">
                                <option value="">No branch</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->code }} · {{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($plan->changed)
            <div class="card mb-5 overflow-hidden">
                <p class="border-b border-line px-5 py-4 font-semibold">Changed</p>
                <div class="max-h-96 divide-y divide-line overflow-y-auto">
                    @foreach ($plan->changed as $c)
                        <div wire:key="chg-{{ $c['user']->id }}" class="px-5 py-3 text-sm">
                            <p class="font-medium">{{ $c['user']->name }} <span class="text-xs text-ink-muted">· {{ $c['row']->nip }}</span></p>
                            @foreach ($c['changes'] as $field => [$from, $to])
                                @php
                                    $label = ['nip' => 'NIP', 'name' => 'Name', 'job_title' => 'Position', 'division' => 'Division', 'branch_id' => 'Branch'][$field];
                                    if ($field === 'branch_id') { $from = $branchNames[$from] ?? null; $to = $branchNames[$to] ?? null; }
                                @endphp
                                <p class="text-xs text-ink-muted">{{ $label }}: <span class="line-through">{{ $from ?? 'none' }}</span> → <span class="font-medium text-ink">{{ $to ?? 'none' }}</span></p>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif


        @if ($plan->added)
            <div class="card mb-5 overflow-hidden">
                <p class="border-b border-line px-5 py-4 font-semibold">New <span class="text-xs font-normal text-ink-muted">· first {{ min(50, count($plan->added)) }}</span></p>
                <div class="max-h-96 divide-y divide-line overflow-y-auto">
                    @foreach (array_slice($plan->added, 0, 50) as $a)
                        <div wire:key="add-{{ $a['row']->nip }}" class="flex flex-wrap items-baseline gap-x-2 px-5 py-2.5 text-sm">
                            <span class="font-medium">{{ $a['row']->name }}</span>
                            <span class="text-xs text-ink-muted">{{ $a['row']->nip }} · {{ $a['row']->jobTitle ?? '-' }} · {{ $branchNames[$a['branch_id']] ?? $a['row']->office }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="button" wire:click="apply" wire:loading.attr="disabled" wire:target="apply"
                    wire:confirm="Apply this file? {{ $s['added'] }} new users, {{ $s['changed'] }} changes."
                    class="btn-primary">
                <span wire:loading.remove wire:target="apply">Apply</span>
                <span wire:loading wire:target="apply">Applying...</span>
            </button>
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <div class="card mt-5 overflow-hidden">
            <p class="border-b border-line px-5 py-4 font-semibold">Recent imports</p>
            <div class="divide-y divide-line">
                @foreach ($recent as $r)
                    <div class="flex flex-wrap items-baseline gap-x-2 px-5 py-3 text-sm">
                        <span class="font-medium">{{ $r->file_name }}</span>
                        <span class="text-xs text-ink-muted">
                            {{ $r->created_at->timezone($timezone)->format('d M Y H:i') }} · {{ $r->user?->name ?? 'command line' }} ·
                            {{ $r->summary['added'] }} new, {{ $r->summary['changed'] }} changed
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
