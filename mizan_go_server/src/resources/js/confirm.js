// wire:confirm asks with the admin's own dialog (components/confirm-dialog) instead of the browser's confirm().
// Livewire gives each wire:confirm element an __livewire_confirm(action, instead); ours swaps it after Livewire's,
// stops the click right away and runs the action once the dialog says yes. wire:confirm.prompt stays as it was.
// A plain form asks the same way with data-confirm="Message?" (sign out, for one).

// How a message may start → the button's label; red ones take something away
const VERBS = {
    delete: { button: 'Delete', danger: true },
    remove: { button: 'Remove', danger: true },
    deactivate: { button: 'Deactivate', danger: true },
    take: { button: 'Take down', danger: true },
    // "Cancel" already names the button that closes the dialog
    cancel: { button: 'Cancel it', dismiss: 'Keep it', danger: true },
    'sign out': { button: 'Sign out', danger: true, icon: 'logout' },
    activate: { button: 'Activate' },
    apply: { button: 'Apply' },
    approve: { button: 'Approve' },
    send: { button: 'Send' },
    show: { button: 'Show' },
    make: { button: 'Confirm' },
    'go back': { button: 'Go back' },
};

/** "Delete X? 12 people lose it." → title "Delete X?", body "12 people lose it.", a red "Delete" button. */
export function describe(message, el) {
    const text = message.replaceAll('\\n', '\n').trim() || 'Are you sure?';
    const cut = text.indexOf('?');
    const title = cut < 0 ? text : text.slice(0, cut + 1);
    const body = cut < 0 ? '' : text.slice(cut + 1).trim();
    const lower = title.toLowerCase();
    const verb = Object.keys(VERBS).find((v) => lower.startsWith(v + ' '));
    const look = VERBS[verb] ?? { button: 'Confirm' };
    const danger = el?.dataset.confirmDanger !== undefined ? el.dataset.confirmDanger !== 'false' : Boolean(look.danger);

    return {
        title,
        body,
        button: el?.dataset.confirmButton || look.button,
        dismiss: look.dismiss ?? 'Cancel',
        danger,
        icon: look.icon ?? (danger ? 'trash' : 'alert'),
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('confirmDialog', () => ({
        open: false,
        title: '',
        body: '',
        button: 'Confirm',
        dismiss: 'Cancel',
        danger: false,
        icon: 'alert',
        resolve: null,
        ask({ title, body, button, dismiss, danger, icon, resolve }) {
            this.resolve?.(false);
            Object.assign(this, { title, body, button, dismiss, danger, icon, resolve, open: true });
            this.$nextTick(() => this.$refs.yes.focus());
        },
        answer(yes) {
            if (!this.open) return;
            this.open = false;
            const resolve = this.resolve;
            this.resolve = null;
            resolve?.(yes);
        },
    }));
});

function ask(message, el) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('confirm-ask', { detail: { ...describe(message, el), resolve } }));
    });
}

// Plain forms: the submit waits for the dialog, then goes ahead without asking again
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.confirm === undefined) return;
    event.preventDefault();
    ask(form.dataset.confirm, form).then((yes) => yes && form.submit());
}, true);

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('directive.init', ({ el, directive }) => {
        if (directive.value !== 'confirm' || directive.modifiers.includes('prompt')) return;
        el.__livewire_confirm = (action, instead) => {
            // Nothing else on the element handles this click; the action runs later, if at all
            instead();
            ask(directive.expression, el).then((yes) => yes && action());
        };
    });
});
