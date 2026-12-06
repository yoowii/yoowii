(() => {
    function enhance(root) {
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
