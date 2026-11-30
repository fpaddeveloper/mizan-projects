<div>
    <x-page-header title="Dashboard categories" description="The first screen of the app's Dashboard tab. People see a category only when it has dashboards for them.">
        <x-slot:actions>
            <a href="{{ route('dashboards.index') }}" wire:navigate class="btn-ghost"><x-icon name="chart" class="h-4 w-4" /> Dashboards</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="add" class="card mb-5 p-5">
        <h2 class="font-semibold">Add a category</h2>
        <div class="mt-3 flex flex-col gap-2 lg:flex-row lg:items-start">
            <div class="flex-1">
                <label for="new-name" class="sr-only">Name</label>
                <input id="new-name" wire:model.live.debounce.400ms="newName" maxlength="50" placeholder="Category name, e.g. Funding" class="field">
                @error('newName') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label for="new-icon" class="sr-only">Icon</label>
            <select id="new-icon" wire:model="newIcon" class="field lg:w-44">
                @foreach ($icons as $icon)
                    <option value="{{ $icon->value }}">{{ $icon->label() }}</option>
                @endforeach
            </select>
            <label for="new-color" class="sr-only">Color</label>
            <select id="new-color" wire:model="newColor" class="field lg:w-36">
                @foreach ($colors as $color)
                    <option value="{{ $color->value }}">{{ $color->label() }}</option>
                @endforeach
            </select>
            <button class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="add"><x-icon name="plus" class="h-4 w-4" /> Add</button>
        </div>
        <p class="field-hint">Icon and color are suggested from the name; change them if they don't fit.</p>
    </form>

    @if ($rows)
        <form wire:submit="save" class="card overflow-hidden">
            <div class="divide-y divide-line">
                @foreach ($rows as $i => $row)
                    @php($swatch = \App\Dashboard\CategoryColor::tryFrom($row['color'])?->hex() ?? '#999')
                    <div wire:key="cat-{{ md5($row['original']) }}" class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <div class="flex flex-col">
                            <button type="button" wire:click="moveUp({{ $i }})" @disabled($loop->first) title="Move up" aria-label="Move {{ $row['original'] }} up" class="rounded p-0.5 text-ink-muted hover:bg-primary-soft hover:text-primary disabled:opacity-30"><x-icon name="chevron-up" class="h-4 w-4" /></button>
                            <button type="button" wire:click="moveDown({{ $i }})" @disabled($loop->last) title="Move down" aria-label="Move {{ $row['original'] }} down" class="rounded p-0.5 text-ink-muted hover:bg-primary-soft hover:text-primary disabled:opacity-30"><x-icon name="chevron-down" class="h-4 w-4" /></button>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white" style="background: {{ $swatch }}">
                            {{ mb_strtoupper(mb_substr($row['name'] ?: $row['original'], 0, 1)) }}
                        </span>
                        <div class="min-w-48 flex-1">
                            <label class="sr-only" for="name-{{ $i }}">Name</label>
                            <input id="name-{{ $i }}" wire:model.blur="rows.{{ $i }}.name" maxlength="50" class="field font-semibold">
                            @error("rows.$i.name") <p class="field-error">{{ $message }}</p> @enderror
                            <p class="mt-1 text-xs text-ink-muted">
                                @if ($row['count'] > 0)
                                    <a href="{{ route('dashboards.index', ['category' => $row['original']]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-deep">{{ $row['count'] }} {{ $row['count'] === 1 ? 'dashboard' : 'dashboards' }}</a>
                                @else
                                    No dashboards yet, so it's hidden in the app
                                @endif
                                @if ($row['name'] !== $row['original'] && $row['count'] > 0) · its dashboards move to the new name when you save @endif
                            </p>
                        </div>
                        <label class="sr-only" for="icon-{{ $i }}">Icon</label>
                        <select id="icon-{{ $i }}" wire:model="rows.{{ $i }}.icon" class="field w-40">
                            @foreach ($icons as $icon)
                                <option value="{{ $icon->value }}">{{ $icon->label() }}</option>
                            @endforeach
                        </select>
                        <label class="sr-only" for="color-{{ $i }}">Color</label>
                        <select id="color-{{ $i }}" wire:model.live="rows.{{ $i }}.color" class="field w-32">
                            @foreach ($colors as $color)
                                <option value="{{ $color->value }}">{{ $color->label() }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="remove({{ $i }})"
                                wire:confirm="{{ $row['count'] > 0 ? 'Remove '.$row['original'].'? Its '.$row['count'].' dashboard(s) will have no category.' : 'Remove '.$row['original'].'?' }}"
                                title="Remove" aria-label="Remove {{ $row['original'] }}" class="icon-btn-danger">
                            <x-icon name="trash" class="h-4 w-4" />
                        </button>
                    </div>
                @endforeach
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-line px-5 py-3">
                <p class="mr-auto text-xs text-ink-muted">Names, icons, colors and order are saved together.</p>
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="save">Save changes</button>
            </div>
        </form>
    @else
        <div class="card">
            <x-empty-state icon="chart" title="No categories yet" description="Add one above, then pick it in a dashboard's Category field." />
        </div>
    @endif
</div>
