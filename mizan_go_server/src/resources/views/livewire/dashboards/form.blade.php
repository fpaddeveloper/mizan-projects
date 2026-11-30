<div>
    <a href="{{ route('dashboards.index') }}" wire:navigate class="mb-4 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <x-icon name="chevron-left" class="h-4 w-4" /> Dashboards
    </a>
    <x-page-header :title="$dashboardId ? 'Edit dashboard' : 'New dashboard'"
                   :description="$dashboardId ? 'Changes show in the app the next time the Dashboard tab is opened.' : 'Shown as a card in the app\'s Dashboard tab while active.'">
        @if ($dashboardId)
            <x-slot:actions>
                <button wire:click="delete" wire:confirm="Delete this dashboard?" class="btn-danger"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid gap-5 xl:grid-cols-5">
        <form wire:submit="save" class="card space-y-5 p-5 xl:col-span-3">
            <div>
                <label for="title" class="field-label">Title</label>
                <input id="title" wire:model.live.debounce.300ms="title" required maxlength="80" class="field">
            </div>
            <div>
                <label for="description" class="field-label">Description (optional)</label>
                <textarea id="description" wire:model.live.debounce.300ms="description" maxlength="300" rows="2" class="field"></textarea>
            </div>
            <div>
                <label for="category" class="field-label">Category (optional)</label>
                <input id="category" wire:model.live.debounce.300ms="category" maxlength="50" list="dashboard-categories" placeholder="e.g. Funding" class="field">
                <datalist id="dashboard-categories">
                    @foreach ($categories as $c)
                        <option value="{{ $c }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div>
                <label for="embedUrl" class="field-label">Looker Studio embed URL</label>
                <input id="embedUrl" type="url" wire:model.live.debounce.400ms="embedUrl" required pattern="https://.*"
                       placeholder="https://lookerstudio.google.com/embed/reporting/…/page/…" class="field">
                <p class="mt-1.5 text-xs {{ $looksLikeShareUrl ? 'text-warning' : 'text-ink-faint' }}">
                    {{ $looksLikeShareUrl
                        ? 'This looks like a share link. Use the embed link instead (File → Embed report), otherwise it may not open inside the app.'
                        : 'Without “params” — filters below are added per user.' }}
                </p>
            </div>

            {{-- Thumbnail --}}
            <div class="text-sm">
                <span class="field-label">Thumbnail (optional)</span>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="btn-ghost cursor-pointer">
                        <x-icon name="image" class="h-4 w-4" />
                        {{ $thumbnail ? 'Change image' : ($currentThumbnail ? 'Replace image' : 'Choose image') }}
                        <input type="file" wire:model="thumbnail" accept="image/jpeg,image/png" class="sr-only">
                    </label>
                    <span wire:loading wire:target="thumbnail" class="text-xs text-primary">Uploading...</span>
                    @if ($thumbnail)
                        <span class="truncate text-xs text-ink-muted">{{ $thumbnail->getClientOriginalName() }}</span>
                    @endif
                    @if ($currentThumbnail && ! $thumbnail)
                        <label class="flex items-center gap-2 text-sm text-ink-muted">
                            <input type="checkbox" wire:model.live="removeThumbnail" class="h-4 w-4 accent-primary"> Remove current image
                        </label>
                    @endif
                </div>
                <p class="mt-1.5 text-xs text-ink-faint">JPEG or PNG, max 5 MB, ideally 16:9. Without an image the app shows a plain card.</p>
            </div>

            {{-- Who sees it --}}
            <div class="space-y-3">
                <div>
                    <p class="text-sm font-medium">Who sees this dashboard</p>
                    <p class="mt-0.5 text-xs text-ink-muted">Only these people get the card in the app. Its maintainers always see it.</p>
                </div>
                @include('livewire.partials.audience-picker', ['everyoneHint' => 'Every active employee. Turn off to pick divisions, areas, branches, job titles, roles or people.'])
            </div>

            {{-- Filters --}}
            <div class="space-y-3">
                <div>
                    <p class="text-sm font-medium">URL filters</p>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Each filter is filled from a profile attribute of the user, e.g. their area. The choices come from the system, so new
                        areas or branches are picked up without editing the dashboard.
                    </p>
                </div>

                @foreach ($rows as $i => $row)
                    @php
                        $attribute = \App\Dashboard\ProfileAttribute::from($row['attribute']);
                        $values = $attributeValues[$row['attribute']] ?? [];
                    @endphp
                    <div wire:key="{{ $row['key'] }}" class="space-y-3 rounded-xl border border-line bg-canvas p-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Filter {{ $i + 1 }}</p>
                            <button type="button" wire:click="removeRow({{ $i }})"
                                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-ink-muted transition hover:bg-danger-soft hover:text-danger">
                                <x-icon name="trash" class="h-3.5 w-3.5" /> Remove
                            </button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="text-sm">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Filter ID</span>
                                <input wire:model.live.debounce.300ms="rows.{{ $i }}.paramId" required pattern="[A-Za-z0-9_]{1,50}"
                                       title="Letters, digits and _ only, e.g. df25" placeholder="df25" class="field">
                            </label>
                            <label class="text-sm">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Match with profile</span>
                                <select wire:model.live="rows.{{ $i }}.attribute" class="field">
                                    @foreach ($profileAttributes as $attr)
                                        <option value="{{ $attr->value }}">{{ $attr->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        <div class="text-xs">
                            <span class="font-medium text-ink-muted">Values from the system · {{ count($values) }} {{ count($values) === 1 ? 'value' : 'values' }}</span>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @forelse (array_slice($values, 0, 12) as $v)
                                    <span class="rounded-md bg-surface px-2 py-0.5 ring-1 ring-line">{{ $v }}</span>
                                @empty
                                    <span class="text-ink-faint">None yet: no user has this field filled in.</span>
                                @endforelse
                                @if (count($values) > 12)
                                    <span class="px-1 py-0.5 text-ink-faint">+{{ count($values) - 12 }} more</span>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-3 rounded-lg border border-line bg-surface p-3">
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" wire:model.live="rows.{{ $i }}.userSelectable" class="mt-0.5 h-4 w-4 accent-primary">
                                <span>
                                    <span class="font-medium">Show as a filter button in the app</span>
                                    <span class="block text-xs text-ink-muted">
                                        A dropdown next to the dashboard title. Users who see the button pick a value themselves; it starts at “All”,
                                        which applies every value in their dropdown. Everyone else gets their own profile value.
                                        @if ($attribute->isTiedToArea())
                                            A branch belongs to an area, so they only see the branches of their own area.
                                        @endif
                                    </span>
                                </span>
                            </label>
                            @if ($row['userSelectable'])
                                <div class="grid gap-3 pl-6 sm:grid-cols-2">
                                    <label class="text-sm">
                                        <span class="mb-1 block text-xs font-medium text-ink-muted">Button label</span>
                                        <input wire:model.live.debounce.300ms="rows.{{ $i }}.buttonLabel" required maxlength="40" placeholder="e.g. Area" class="field">
                                    </label>
                                    @php
                                        $picked = $row['visiblePositions'];
                                        // Checked ones first, so they stay in view however long the list is
                                        $ordered = collect($positions)->sortBy(fn ($p) => in_array($p, $picked, true) ? 0 : 1)->values();
                                    @endphp
                                    <div class="text-sm sm:col-span-2" x-data="{ q: '' }">
                                        <div class="mb-1.5 flex items-center justify-between gap-2">
                                            <span class="text-xs font-medium text-ink-muted">Positions that see the button</span>
                                            @if (count($picked) > 0)
                                                <span class="flex items-center gap-2 text-xs">
                                                    <span class="rounded-full bg-primary-soft px-2 py-0.5 font-semibold text-primary">{{ count($picked) }} of {{ count($positions) }}</span>
                                                    <button type="button" wire:click="$set('rows.{{ $i }}.visiblePositions', [])" class="font-semibold text-ink-muted hover:text-danger">Clear</button>
                                                </span>
                                            @else
                                                <span class="rounded-full bg-success-soft px-2 py-0.5 text-xs font-semibold text-success">All positions</span>
                                            @endif
                                        </div>
                                        @if ($ordered->isEmpty())
                                            <span class="text-xs text-ink-faint">No positions yet (set a job title on users).</span>
                                        @else
                                            <div class="rounded-lg border border-line">
                                                @if ($ordered->count() > 8)
                                                    <div class="relative border-b border-line">
                                                        <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ink-faint" />
                                                        <input type="search" x-model="q" placeholder="Find a position" aria-label="Find a position"
                                                               class="w-full rounded-t-lg bg-transparent py-1.5 pl-8 pr-2 text-sm placeholder:text-ink-faint focus:outline-none">
                                                    </div>
                                                @endif
                                                <div class="relative">
                                                    <div class="flex max-h-28 flex-wrap content-start gap-1.5 overflow-y-auto p-2 pb-4">
                                                        @foreach ($ordered as $p)
                                                            <label wire:key="{{ $row['key'] }}-pos-{{ md5($p) }}" x-show="!q || @js(mb_strtolower($p)).includes(q.toLowerCase())" class="relative cursor-pointer">
                                                                {{-- relative: the hidden box stays inside the scrolling list instead of stretching the page --}}
                                                                <input type="checkbox" wire:model.live="rows.{{ $i }}.visiblePositions" value="{{ $p }}" class="peer sr-only">
                                                                <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-1 text-xs text-ink-muted transition hover:border-primary hover:bg-primary-soft hover:text-primary
                                                                             peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-checked:hover:border-primary-deep peer-checked:hover:bg-primary-deep peer-checked:hover:text-white
                                                                             peer-focus-visible:ring-2 peer-focus-visible:ring-primary/40">
                                                                    @if (in_array($p, $picked, true)) <span aria-hidden="true">✓</span> @endif
                                                                    {{ $p }}
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    {{-- More below: fades out instead of ending in a hard cut --}}
                                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-4 rounded-b-lg bg-gradient-to-t from-surface"></div>
                                                </div>
                                            </div>
                                        @endif
                                        <span class="mt-1 block text-xs text-ink-faint">
                                            {{ count($picked) === 0 ? 'None picked = every position sees it.' : 'Other positions get their own profile value.' }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <label class="block text-sm">
                            <span class="mb-1 block text-xs font-medium text-ink-muted">When the user's {{ mb_strtolower($attribute->label()) }} is empty</span>
                            <select wire:model.live="rows.{{ $i }}.unmatched" class="field">
                                @foreach ($unmatchedOptions as $u)
                                    <option value="{{ $u->value }}">{{ $u->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                @endforeach
                <button type="button" wire:click="addRow" @disabled(count($rows) >= 10)
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-dashed border-line px-4 text-sm font-medium text-ink-muted transition hover:border-primary hover:text-primary disabled:opacity-50">
                    <x-icon name="plus" class="h-4 w-4" /> Add filter
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm">
                    <span class="field-label">Order</span>
                    <input type="number" wire:model="sortOrder" min="-1000" max="1000" class="field">
                    <span class="mt-1 block text-xs text-ink-faint">Lower shows first in the app.</span>
                </label>
                <label class="flex items-center gap-2 self-center text-sm">
                    <input type="checkbox" wire:model="active" class="h-4 w-4 accent-primary"> Active (shown in the app)
                </label>
            </div>

            @if ($errorMessage)
                <p class="flex items-center gap-1.5 text-sm text-danger-text"><x-icon name="alert" class="h-4 w-4" /> {{ $errorMessage }}</p>
            @endif
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="save,thumbnail">
                <span wire:loading wire:target="save">Saving...</span>
                <span wire:loading.remove wire:target="save">{{ $dashboardId ? 'Save changes' : 'Create dashboard' }}</span>
            </button>
        </form>

        <div class="space-y-4 xl:col-span-2">
            <div>
                <p class="mb-1.5 text-sm font-medium">Card in the app</p>
                <div class="rounded-2xl bg-canvas p-4">
                    @if ($thumbnailPreview)
                        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
                            <img src="{{ $thumbnailPreview }}" alt="" class="aspect-video w-full object-cover">
                            <div class="p-3.5">
                                <p class="font-semibold leading-snug">{{ $title ?: 'Dashboard title' }}</p>
                                @if ($description)
                                    <p class="mt-1 line-clamp-2 text-xs text-ink-muted">{{ $description }}</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 shadow-sm">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon name="chart" class="h-5 w-5" /></div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $title ?: 'Dashboard title' }}</p>
                                @if ($description)
                                    <p class="mt-0.5 line-clamp-2 text-xs text-ink-muted">{{ $description }}</p>
                                @endif
                            </div>
                            <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-ink-faint" />
                        </div>
                    @endif
                </div>
            </div>

            {{-- Preview as a user --}}
            <div class="card space-y-3 p-4">
                <div>
                    <p class="text-sm font-medium">Preview as a user</p>
                    <p class="text-xs text-ink-muted">What the app shows this user, with the filters as they are in the form.</p>
                </div>
                <select wire:model.live="previewUserId" class="field" aria-label="Preview as">
                    @foreach ($previewUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->pickerLabel() }}{{ $u->job_title ? ' · '.$u->job_title : '' }}{{ $u->area ? ' · '.$u->area : '' }}</option>
                    @endforeach
                </select>
                @if ($preview === null)
                    <p class="text-xs text-ink-faint">No active users yet.</p>
                @elseif (count($rows) === 0)
                    <p class="text-xs text-ink-faint">No filters: every user opens the same URL.</p>
                @endif
                @if ($preview && count($preview['notes']) > 0)
                    <ul class="space-y-0.5 text-xs text-ink-muted">
                        @foreach ($preview['notes'] as $note)
                            <li>• {{ $note }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($preview && $preview['hidden'])
                    <p class="rounded-lg bg-warning-soft px-3 py-2 text-xs text-warning">This user does not see the dashboard.</p>
                @elseif ($preview && $preview['url'])
                    {{-- With "All" on a long filter the URL runs to thousands of characters: a short scrolling box, not the whole page --}}
                    <div x-data="{ full: false }">
                        <p :class="full ? 'max-h-72' : 'max-h-20'" class="overflow-y-auto break-all rounded-lg bg-canvas px-3 py-2 text-[11px] leading-relaxed text-ink-muted">{{ $preview['url'] }}</p>
                        @if (mb_strlen($preview['url']) > 300)
                            <button type="button" @click="full = !full" class="mt-1 text-xs font-semibold text-primary hover:text-primary-deep"
                                    x-text="full ? 'Show less' : @js('Show more ('.number_format(mb_strlen($preview['url'])).' characters)')"></button>
                        @endif
                    </div>
                    <a href="{{ $preview['url'] }}" target="_blank" rel="noreferrer" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">
                        Open in a new tab <x-icon name="external" class="h-3.5 w-3.5" />
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
