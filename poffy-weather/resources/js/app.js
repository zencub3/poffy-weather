const resetForms = () => document.querySelectorAll('form[aria-busy]').forEach(form => {
    form.removeAttribute('aria-busy');
    const button = form.querySelector('button[type="submit"]');
    if (button?.dataset.originalLabel) {
        button.innerHTML = button.dataset.originalLabel;
        button.disabled = false;
    }
});
window.addEventListener('pageshow', resetForms);
document.addEventListener('submit', event => {
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');
    if (!button || form.getAttribute('method')?.toLowerCase() !== 'post') return;
    if (form.getAttribute('aria-busy') === 'true') { event.preventDefault(); return; }
    form.setAttribute('aria-busy', 'true');
    button.dataset.originalLabel = button.innerHTML;
    button.disabled = true;
    button.textContent = /start|replay/.test(form.action) ? 'Fetching the latest weather…' : 'Saving your answer…';
});
