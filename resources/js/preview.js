const theme = document.querySelector('#theme-select');
theme.value = document.documentElement.dataset.theme;
theme.addEventListener('change', () => {
    document.documentElement.dataset.theme = theme.value;
    try {
        localStorage.setItem('lf-preview-theme', theme.value);
        localStorage.setItem('erp-theme', theme.value);
    } catch {}
});

document.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => {
    const button = form.querySelector('button');
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
}));
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[aria-busy]').forEach(button => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    });
});

document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = 'Copied';
    } catch {
        const range = document.createRange();
        range.selectNodeContents(button.previousElementSibling);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        button.textContent = 'Selected';
    }
    document.querySelector('.note').textContent = button.textContent + ' · ' + button.getAttribute('aria-label').slice(5);
    setTimeout(() => button.textContent = 'Copy', 2000);
}));

document.querySelector('#filter')?.addEventListener('input', event => {
    const query = event.target.value.trim().toLowerCase();
    document.querySelectorAll('.record').forEach(row => {
        row.hidden = !row.textContent.toLowerCase().includes(query);
    });
    document.querySelector('#empty').hidden = !!document.querySelector('.record:not([hidden])');
});

document.querySelector('.choose')?.addEventListener('change', event => {
    document.querySelectorAll('[data-role]').forEach(button => {
        button.closest('article').hidden = !!event.target.value && button.dataset.role !== event.target.value;
    });
});

const switcher = document.querySelector('.switch');
if (switcher) {
    document.addEventListener('click', event => {
        if (!switcher.contains(event.target)) switcher.open = false;
    });
    switcher.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            switcher.open = false;
            switcher.querySelector('summary').focus();
        }
    });
}
document.querySelector('nav [aria-current]')?.scrollIntoView({block: 'nearest', inline: 'nearest'});
