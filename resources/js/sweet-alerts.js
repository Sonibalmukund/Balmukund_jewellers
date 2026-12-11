import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const brandLogo = document.querySelector('meta[name="brand-logo"]')?.content;

const BalmukundAlert = Swal.mixin({
    buttonsStyling: false,
    imageUrl: brandLogo,
    imageWidth: 120,
    imageHeight: 80,
    imageAlt: 'Balmukund Jewellers',
    customClass: {
        popup: 'bj-swal-popup',
        image: 'bj-swal-logo',
        title: 'bj-swal-title',
        htmlContainer: 'bj-swal-text',
        confirmButton: 'bj-swal-confirm',
        cancelButton: 'bj-swal-cancel',
        actions: 'bj-swal-actions',
    },
});

window.BalmukundAlert = BalmukundAlert;

const actionDefaults = {
    create: {
        title: 'Create this record?',
        text: 'Please confirm the details before saving.',
        confirm: 'Yes, create it',
    },
    update: {
        title: 'Save these changes?',
        text: 'The existing record will be updated.',
        confirm: 'Yes, save changes',
    },
    delete: {
        title: 'Delete this record?',
        text: 'This action may not be recoverable.',
        confirm: 'Yes, delete it',
    },
};

document.addEventListener('DOMContentLoaded', () => {
    const messages = document.getElementById('appNotifications');
    const success = messages?.dataset.success?.trim();
    const error = messages?.dataset.error?.trim();

    if (success) {
        BalmukundAlert.fire({
            title: 'Completed successfully',
            text: success,
            confirmButtonText: 'Done',
        });
    } else if (error) {
        BalmukundAlert.fire({
            title: 'Please review the details',
            text: error,
            confirmButtonText: 'Review',
        });
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-swal-confirm]');
    if (!form || event.defaultPrevented || form.dataset.swalConfirmed === 'true') return;

    event.preventDefault();
    const action = form.dataset.swalAction || 'update';
    const defaults = actionDefaults[action] || actionDefaults.update;
    const result = await BalmukundAlert.fire({
        title: form.dataset.swalTitle || defaults.title,
        text: form.dataset.swalText || defaults.text,
        showCancelButton: true,
        reverseButtons: true,
        focusCancel: action === 'delete',
        confirmButtonText: form.dataset.swalConfirmText || defaults.confirm,
        cancelButtonText: 'Cancel',
    });

    if (result.isConfirmed) {
        form.dataset.swalConfirmed = 'true';
        HTMLFormElement.prototype.submit.call(form);
    }
});
