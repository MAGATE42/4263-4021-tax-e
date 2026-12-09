const confirmation = document.querySelector('#confirmation');
let pendingForm;
let trigger;
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.dataset.confirm) return;
    if (!confirmation || typeof confirmation.showModal !== 'function') {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        return;
    }
    event.preventDefault();
    pendingForm = form;
    trigger = event.submitter;
    confirmation.querySelector('h2').textContent = form.dataset.confirm;
    confirmation.returnValue = 'cancel';
    confirmation.showModal();
});
confirmation?.addEventListener('close', () => {
    if (pendingForm && confirmation.returnValue === 'confirm') {
        HTMLFormElement.prototype.submit.call(pendingForm);
    } else {
        trigger?.focus();
    }
    pendingForm = null;
});