/**
 * Asks for confirmation before submitting any form that has a `data-confirm` attribute.
 *
 *   data-confirm         message (required)
 *   data-confirm-title   dialog title (optional)
 *   data-confirm-accept  label of the confirm button (optional)
 *
 * Uses the <dialog id="confirm-dialog"> from templates/admin/_confirm_dialog.html.twig,
 * falling back to window.confirm() when the dialog is not on the page.
 */
let pendingForm = null;

const submitConfirmed = (form) => {
    form.dataset.confirmed = 'true';
    form.requestSubmit();
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
        return;
    }

    event.preventDefault();

    const dialog = document.getElementById('confirm-dialog');
    if (!(dialog instanceof HTMLDialogElement)) {
        if (window.confirm(form.dataset.confirm)) {
            submitConfirmed(form);
        }
        return;
    }

    pendingForm = form;
    dialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirmTitle ?? 'Are you sure?';
    dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
    dialog.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmAccept ?? 'Confirm';
    dialog.returnValue = '';
    dialog.showModal();
});

document.addEventListener('close', (event) => {
    const dialog = event.target;

    if (!(dialog instanceof HTMLDialogElement) || dialog.id !== 'confirm-dialog') {
        return;
    }

    if (dialog.returnValue === 'accept' && pendingForm) {
        submitConfirmed(pendingForm);
    }

    pendingForm = null;
}, true);
