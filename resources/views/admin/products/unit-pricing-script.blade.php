const rateEditor = document.getElementById('product-rate-editor');
const primaryUnit = document.getElementById('product-primary-uom');
const rateGroups = Array.from(rateEditor.querySelectorAll('[data-primary-unit]'));

function showSecondaryRates() {
    rateGroups.forEach(group => {
        group.hidden = group.dataset.primaryUnit !== primaryUnit.value;
    });
    document.getElementById('product-rate-prompt').hidden = Boolean(primaryUnit.value);
}

function updateFinalPrice(row) {
    const sellingPrice = row.querySelector('[data-price="selling_price"]').value;
    const offerPrice = row.querySelector('[data-price="offer_price"]').value;
    const percentage = Number(row.querySelector('[data-price="offer_percentage"]').value);
    const selling = Number(sellingPrice);
    const discount = offerPrice === '' ? Math.round(selling * percentage) / 100 : Number(offerPrice);
    row.querySelector('output').value = sellingPrice === '' ? '' : Math.max(selling - discount, 0).toFixed(2);
}

function validateSellingPrice(row) {
    const cost = row.querySelector('[data-price="cost_price"]');
    const selling = row.querySelector('[data-price="selling_price"]');
    const error = row.querySelector('[data-selling-price-error]');
    const message = selling.valueAsNumber < cost.valueAsNumber
        ? `Selling price must be greater than or equal to the cost price (${cost.value}).`
        : '';

    selling.setCustomValidity(message);
    error.textContent = message;
    error.hidden = !message;
}

function updateStockInput(row) {
    row.querySelector('[data-stock-count]').disabled = row.querySelector('[data-stock-dependent]').value !== 'YES';
}

const addRateButton = document.getElementById('add-product-rate');
addRateButton.addEventListener('click', () => {
    rateEditor.hidden = false;
    primaryUnit.focus();
});

primaryUnit.addEventListener('change', showSecondaryRates);
rateEditor.addEventListener('change', event => {
    if (event.target.matches('[data-stock-dependent]')) {
        updateStockInput(event.target.closest('[data-secondary-rate]'));
    }
});
rateEditor.addEventListener('input', event => {
    if (event.target.matches('[data-price]')) {
        const row = event.target.closest('[data-secondary-rate]');
        updateFinalPrice(row);
        validateSellingPrice(row);
    }
});

document.getElementById('remove-product-rate').addEventListener('click', () => {
    primaryUnit.value = rateEditor.dataset.initialPrimary;
    rateEditor.querySelectorAll('[data-secondary-rate]').forEach(row => {
        const saved = JSON.parse(row.dataset.savedRate || '{}');
        row.querySelectorAll('input[type="number"], select').forEach(input => {
            const field = input.name.match(/\[(\w+)\]$/)[1];
            input.value = saved[field] ?? (input instanceof HTMLSelectElement ? input.options[0].value : '');
        });
        updateFinalPrice(row);
        validateSellingPrice(row);
        updateStockInput(row);
    });
    showSecondaryRates();
    rateEditor.hidden = !primaryUnit.value;
    (rateEditor.hidden ? addRateButton : primaryUnit).focus();
});

rateEditor.addEventListener('invalid', event => {
    const group = event.target.closest('[data-primary-unit]');
    if (group?.hidden) {
        primaryUnit.value = group.dataset.primaryUnit;
        showSecondaryRates();
    }
}, true);

rateEditor.closest('form').addEventListener('formdata', event => {
    rateEditor.querySelectorAll('[data-secondary-rate]').forEach(row => {
        const inputs = Array.from(row.querySelectorAll('[name]'));
        const priceInputs = Array.from(row.querySelectorAll('[data-price]'));
        const stock = row.querySelector('[data-stock-count]');
        const revalueCount = row.querySelector('[data-stock-revalue-count]');
        const hasStock = !stock.disabled && stock.value !== '';
        const saved = JSON.parse(row.dataset.savedRate || 'null');
        const hasChanges = saved ? inputs.some(input => {
            const field = input.name.match(/\[(\w+)\]$/)[1];
            return !input.disabled && input.value !== String(saved[field] ?? '');
        }) : priceInputs.some(input => input.value !== '') || hasStock || revalueCount.value !== '';
        if (!hasChanges) {
            inputs.forEach(input => event.formData.delete(input.name));
        }
    });
});

showSecondaryRates();
rateEditor.querySelectorAll('[data-secondary-rate]').forEach(row => {
    updateFinalPrice(row);
    validateSellingPrice(row);
});

