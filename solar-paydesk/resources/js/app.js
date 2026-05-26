import './bootstrap';
import '@fortawesome/fontawesome-free/css/all.min.css';

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const message = form.getAttribute('data-confirm') || 'Continue?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-file-trigger]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        document.getElementById(trigger.dataset.fileTrigger)?.click();
    });
});

document.querySelectorAll('input[type="file"][name="bulk_file"]').forEach((input) => {
    input.addEventListener('change', () => {
        if (input.files.length > 0) {
            input.closest('form')?.requestSubmit();
        }
    });
});

document.querySelectorAll('[data-master-search]').forEach((input) => {
    input.addEventListener('input', () => {
        const query = input.value.toLowerCase();
        document.querySelectorAll('[data-master-item]').forEach((item) => {
            item.style.display = item.dataset.name.includes(query) ? '' : 'none';
        });
    });
});

document.querySelectorAll('[data-toggle-target]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.toggleTarget);
        if (target) {
            target.hidden = !target.hidden;
            target.querySelector('input')?.focus();
        }
    });
});
