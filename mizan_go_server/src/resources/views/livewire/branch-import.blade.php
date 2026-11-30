<div>
    <x-page-header title="Import Branches" description="Upload the bank's branch list (new_br, new_brname, new_area) as .xlsx or .csv. Branches are matched by code; users keep their branch and follow its new name or area.">
        <x-slot:actions>
            <a href="{{ route('branches.index') }}" wire:navigate class="btn-ghost">Back to branches</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card mb-5">
        <div class="flex flex-wrap items-center gap-3 px-5 py-4">
            <label class="btn-ghost cursor-pointer">
                <x-icon name="list-check" class="h-4 w-4" />
                {{ $plan ? 'Choose another file' : 'Choose .xlsx or .csv file' }}
                <input type="file" wire:model="file" accept=".xlsx,.csv" class="sr-only">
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
        @php $s = $plan->summary(); $moved = $plan->movedUsers(); @endphp
        <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach (['added' => 'New', 'changed' => 'Changed', 'unchanged' => 'Up to date', 'missing' => 'Not in the file'] as $key => $label)
                <div class="card px-5 py-4">
                    <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ number_format($s[$key]) }}</p>
                </div>
            @endforeach
        </div>

        @if ($plan->problems)
            <div class="mb-5 rounded-lg border border-warning bg-warning-soft px-4 py-3 text-sm text-warning" role="alert">
                <p class="font-medium">Check these rows</p>
                <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach (array_slice($plan->problems, 0, 20) as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($plan->newAreas)
            <div class="mb-5 rounded-lg border border-line bg-surface px-4 py-3 text-sm">
                <p class="font-medium">New areas</p>
                <p class="mt-1 text-xs text-ink-muted">{{ implode(', ', $plan->newAreas) }} will be added to the areas.</p>
            </div>
        @endif

        @if ($plan->changed)
            <div class="card mb-5 overflow-hidden">
                <div class="border-b border-line px-5 py-4">
                    <p class="font-semibold">Changed</p>
                    @if ($moved)
                        <p class="text-xs text-ink-muted">{{ number_format($moved) }} users get a new area; area managers see the branch under its new area.</p>
                    @endif
                </div>
                <div class="max-h-96 divide-y divide-line overflow-y-auto">
                    @foreach ($plan->changed as $c)
                        <div wire:key="chg-{{ $c['branch']->id }}" class="px-5 py-3 text-sm">
                            <p class="font-medium"><span class="code-tag">{{ $c['branch']->code }}</span> {{ $c['branch']->name }} <span class="text-xs text-ink-muted">· {{ number_format($c['branch']->users_count) }} users</span></p>
                            @foreach ($c['changes'] as $field => [$from, $to])
                                @php
                                    $label = ['name' => 'Name', 'area' => 'Area', 'active' => 'Status'][$field];
                                    if ($field === 'active') { $from = 'Inactive'; $to = 'Active'; }
                                @endphp
                                <p class="text-xs text-ink-muted">{{ $label }}: <span class="line-through">{{ $from ?? 'none' }}</span> → <span class="font-medium text-ink">{{ $to }}</span></p>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($plan->missing->isNotEmpty())
            <div class="card mb-5 overflow-hidden">
                <div class="border-b border-line px-5 py-4">
                    <p class="font-semibold">Not in the file</p>
                    <p class="text-xs text-ink-muted">Active branches this file doesn't have. They are never removed; their users keep them.</p>
                    <label class="mt-3 flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model.live="deactivateMissing" class="rounded border-line">
                        Deactivate these branches
                    </label>
                </div>
                <div class="max-h-72 divide-y divide-line overflow-y-auto">
                    @foreach ($plan->missing as $b)
                        <p wire:key="miss-{{ $b->id }}" class="px-5 py-2.5 text-sm"><span class="code-tag">{{ $b->code }}</span> {{ $b->name }} <span class="text-xs text-ink-muted">· {{ $b->area?->name ?? '-' }} · {{ number_format($b->users_count) }} users</span></p>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($plan->added)
            <div class="card mb-5 overflow-hidden">
                <p class="border-b border-line px-5 py-4 font-semibold">New</p>
                <div class="max-h-96 divide-y divide-line overflow-y-auto">
                    @foreach ($plan->added as $a)
                        <p wire:key="add-{{ $a['code'] }}" class="px-5 py-2.5 text-sm"><span class="code-tag">{{ $a['code'] }}</span> {{ $a['name'] }} <span class="text-xs text-ink-muted">· {{ $a['area'] }}</span></p>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex justify-end">
            <button type="button" wire:click="apply" wire:loading.attr="disabled" wire:target="apply"
                    wire:confirm="Apply this file? {{ $s['added'] }} new, {{ $s['changed'] }} changed{{ $moved ? ", $moved users get a new area" : '' }}{{ $deactivateMissing ? ", {$s['missing']} deactivated" : '' }}."
                    class="btn-primary" @disabled($s['added'] + $s['changed'] === 0 && ! ($deactivateMissing && $s['missing']))>
                <span wire:loading.remove wire:target="apply">Apply</span>
                <span wire:loading wire:target="apply">Applying...</span>
            </button>
        </div>
    @endif
</div>
