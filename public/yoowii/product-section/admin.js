(() => {
    function enhance(root) {
        root.querySelectorAll('select.yoowii-product-source:not([data-yoowii-source])').forEach(select => {
            select.dataset.yoowiiSource = '1';
            const form = select.closest('form');
            const name = select.name.replace(/\[source\]$/, '[period]');
            const update = () => {
                const field = form?.elements.namedItem(name);
                const row = field?.closest?.('.yoowii-product-period');
                if (row) row.hidden = !['latest', 'best_sellers', 'recently_ordered'].includes(select.value);
            };
            select.addEventListener('change', update);
            update();
        });
        root.querySelectorAll('select.yoowii-product-layout:not([data-yoowii-layout])').forEach(select => {
            select.dataset.yoowiiLayout = '1';
            const form = select.closest('form');
            const update = () => form?.querySelectorAll('.yoowii-carousel-option').forEach(row => { row.hidden = select.value !== 'carousel'; row.style.display = row.hidden ? 'none' : ''; });
            select.addEventListener('change', update);
            update();
        });
        root.querySelectorAll('select.yoowii-product-choice:not([data-yoowii-search])').forEach(select => {
            select.dataset.yoowiiSearch = '1';
            const search = document.createElement('input');
            search.type = 'search';
            search.className = 'form-control';
            search.placeholder = 'Rechercher par nom ou code';
            search.setAttribute('aria-label', search.placeholder);
            select.before(search);
            search.addEventListener('input', () => {
                const query = search.value.toLocaleLowerCase();
                Array.from(select.options).forEach(option => { option.hidden = option.value !== select.value && !option.text.toLocaleLowerCase().includes(query); });
            });
        });
    }
    const start = () => { enhance(document); new MutationObserver(() => enhance(document)).observe(document.body, {childList: true, subtree: true}); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
