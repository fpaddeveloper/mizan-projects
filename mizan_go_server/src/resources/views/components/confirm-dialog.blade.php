{{-- Asks before a wire:confirm action instead of the browser's own confirm (resources/js/confirm.js). --}}
<div x-data="confirmDialog" x-show="open" x-cloak @confirm-ask.window="ask($event.detail)" @keydown.escape.window="answer(false)"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="alertdialog" aria-modal="true"
     aria-labelledby="confirm-title" aria-describedby="confirm-body">
    <div x-show="open" x-transition.opacity.duration.150ms @click="answer(false)" class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]"></div>
    <div x-show="open" x-trap.noscroll="open"
         x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="translate-y-2 scale-95 opacity-0"
         x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="scale-95 opacity-0"
         class="relative w-full max-w-md rounded-card bg-surface p-6 shadow-pop">
        <div class="flex gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                  :class="danger ? 'bg-danger-soft text-danger' : 'bg-primary-soft text-primary'">
                <template x-if="icon === 'trash'"><x-icon name="trash" /></template>
                <template x-if="icon === 'logout'"><x-icon name="logout" /></template>
                <template x-if="icon === 'alert'"><x-icon name="alert" /></template>
            </span>
            <div class="min-w-0 flex-1 pt-1">
                <h2 id="confirm-title" class="text-base font-semibold text-ink" x-text="title"></h2>
                <p id="confirm-body" x-show="body" class="mt-1.5 whitespace-pre-line text-sm text-ink-muted" x-text="body"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end sm:gap-3">
            <button type="button" @click="answer(false)" class="btn-ghost" x-text="dismiss"></button>
            <button type="button" x-ref="yes" @click="answer(true)" x-text="button"
                    :class="danger ? 'btn bg-danger text-white hover:bg-danger-text' : 'btn-primary'"></button>
        </div>
    </div>
</div>
