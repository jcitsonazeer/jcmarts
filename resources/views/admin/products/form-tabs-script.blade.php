const productTabs = document.querySelector('[data-product-tabs]');
const productTabsForm = productTabs.closest('form');
const productTabButtons = Array.from(productTabs.querySelectorAll('[role="tab"]'));

function selectProductTab(selected) {
    productTabButtons.forEach(tab => {
        const active = tab === selected;
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        const panel = document.getElementById(tab.getAttribute('aria-controls'));
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.hidden = !active;
    });
}

productTabButtons.forEach((tab, index) => {
    tab.addEventListener('click', () => selectProductTab(tab));
    tab.addEventListener('keydown', event => {
        const positions = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: productTabButtons.length - 1 };
        if (!(event.key in positions)) {
            return;
        }
        event.preventDefault();
        const next = productTabButtons[(positions[event.key] + productTabButtons.length) % productTabButtons.length];
        selectProductTab(next);
        next.focus();
    });
});

let revealingInvalidField = false;
productTabsForm.addEventListener('invalid', event => {
    const panel = event.target.closest('[data-product-panel]');
    if (!panel || revealingInvalidField) {
        return;
    }
    revealingInvalidField = true;
    selectProductTab(productTabButtons.find(tab => tab.getAttribute('aria-controls') === panel.id));
    setTimeout(() => { revealingInvalidField = false; }, 0);
}, true);

selectProductTab(document.getElementById(`product-tab-${productTabs.dataset.initialPanel}`));
productTabs.hidden = false;
