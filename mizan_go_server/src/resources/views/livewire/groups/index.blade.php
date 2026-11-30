<div>
    <x-page-header title="Groups" description="Each group is a set of permissions. Give groups to people on their user page, with the branches each group covers for them.">
        <x-slot:actions>
            <a href="{{ route('groups.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Group</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />


    <div class="card overflow-hidden">
        <div class="divide-y divide-line">
            @forelse ($groups as $group)
                @php $perms = $group->permissions(); @endphp
                <div wire:key="group-{{ $group->id }}" class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $group->name }}</p>
                        @if ($group->description)
                            <p class="text-xs text-ink-muted">{{ $group->description }}</p>
                        @endif
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($perms as $p)
                                <span class="badge {{ $p->scoped() ? 'bg-primary-soft text-primary-deep' : 'bg-canvas text-ink-muted' }}">{{ $p->label() }}</span>
                            @endforeach
                        </div>
                    </div>
                    <p class="shrink-0 text-sm text-ink-muted">{{ number_format($group->members_count) }} people</p>
                    @if ($editable->has($group->id))
                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('groups.edit', $group->id) }}" wire:navigate class="icon-btn" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                            <button type="button" wire:click="delete({{ $group->id }})" wire:confirm="Delete {{ $group->name }}? {{ $group->members_count }} people lose what it gives them."
                                    class="icon-btn-danger" title="Delete"><x-icon name="trash" class="h-4 w-4" /></button>
                        </div>
                    @endif
                </div>
            @empty
                <x-empty-state icon="shield" title="No groups yet" description="Make a group such as RM Workstation Viewer, tick what it may do, then give it to people on their user page." />
            @endforelse
        </div>
    </div>
</div>
