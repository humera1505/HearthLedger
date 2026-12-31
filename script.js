document.addEventListener('DOMContentLoaded', () => {
    // Native browser validation is retained; this adds a friendly password match check.
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const password = form.querySelector('[name="new_password"]');
            const confirmation = form.querySelector('[name="confirm_password"]');
            if (password && confirmation && password.value !== confirmation.value) {
                event.preventDefault();
                confirmation.setCustomValidity('The passwords do not match.');
                confirmation.reportValidity();
            } else if (confirmation) {
                confirmation.setCustomValidity('');
            }
        });
    });

    // Confirm destructive actions before submitting.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    // Lightweight client-side search for tables; it works alongside server filters.
    document.querySelectorAll('input[data-table-search]').forEach((input) => {
        const table = document.querySelector(input.dataset.tableSearch);
        if (!table) return;
        input.addEventListener('input', () => {
            const term = input.value.toLocaleLowerCase();
            table.querySelectorAll('tbody tr').forEach((row) => {
                row.hidden = !row.textContent.toLocaleLowerCase().includes(term);
            });
        });
    });
});
