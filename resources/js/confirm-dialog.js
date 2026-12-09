/**
 * Boîte de confirmation de l'application.
 *
 * window.appConfirm({ title, message, confirmLabel, tone }) ouvre la fenêtre de confirmation de l'application
 * (components/confirm-dialog.blade.php) au lieu du confirm() du navigateur, et renvoie une promesse
 * qui vaut true si l'utilisateur confirme. Utilisée avant les suppressions et autres actions irréversibles.
 *
 * @author Hamza SRAIDI
 */
const TONES = {
    danger: { button: ['bg-red-600', 'hover:bg-red-500', 'focus-visible:ring-red-500'], icon: ['bg-red-100', 'text-red-600'] },
    primary: { button: ['bg-green-700', 'hover:bg-green-600', 'focus-visible:ring-green-500'], icon: ['bg-green-100', 'text-green-700'] },
};

export function appConfirm({ title, message = '', confirmLabel, tone = 'danger' }) {
    const dialog = document.getElementById('app-confirm');
    if (!dialog) {
        return Promise.resolve(window.confirm([title, message].filter(Boolean).join('\n\n')));
    }

    const confirmButton = dialog.querySelector('[data-confirm]');
    const icon = dialog.querySelector('[data-icon]');
    dialog.querySelector('[data-title]').textContent = title;
    dialog.querySelector('[data-message]').textContent = message;
    confirmButton.textContent = confirmLabel || confirmButton.dataset.defaultLabel;

    for (const style of Object.values(TONES)) {
        confirmButton.classList.remove(...style.button);
        icon.classList.remove(...style.icon);
    }
    confirmButton.classList.add(...(TONES[tone] ?? TONES.danger).button);
    icon.classList.add(...(TONES[tone] ?? TONES.danger).icon);

    dialog.returnValue = 'cancel';
    dialog.showModal();
    dialog.querySelector('[data-cancel]').focus();

    return new Promise((resolve) => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
}

window.appConfirm = appConfirm;
