(() => {
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-product-section-prev], [data-product-section-next]');
        if (!button) return;
        const viewport = button.closest('.yoowii-product-section').querySelector('.yoowii-product-section__carousel');
        if (!viewport) return;
        const item = viewport.querySelector('.yoowii-product-section__item');
        const distance = item ? item.getBoundingClientRect().width + parseFloat(getComputedStyle(viewport).gap || 0) : viewport.clientWidth;
        viewport.scrollBy({left: button.hasAttribute('data-product-section-prev') ? -distance : distance, behavior: 'auto'});
    });
    document.addEventListener('keydown', event => {
        if (!event.target.matches('.yoowii-product-section__carousel') || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        event.target.scrollBy({left: event.key === 'ArrowLeft' ? -event.target.clientWidth / 2 : event.target.clientWidth / 2, behavior: 'auto'});
    });
})();
