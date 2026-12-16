const categoryInput = document.getElementById('product-category');
const categoryId = document.getElementById('product-category-id');
const categoryOptions = Array.from(document.getElementById('product-category-options').options);
const subcategorySelect = document.getElementById('product-subcategory');
const subcategoryOptions = Array.from(subcategorySelect.options).slice(1);

function filterSubcategories() {
    const categoryName = categoryInput.value.trim().toLowerCase();
    const matches = categoryOptions.filter(option => option.value.toLowerCase() === categoryName);
    const category = matches.find(option => option.dataset.categoryId === categoryId.value) || matches[0];
    categoryId.value = category?.dataset.categoryId || '';
    categoryInput.setCustomValidity(categoryName && !category ? 'Select a category from the suggestions.' : '');

    const selected = subcategorySelect.value;
    subcategorySelect.length = 1;
    subcategoryOptions
        .filter(option => option.dataset.category === categoryId.value)
        .forEach(option => subcategorySelect.add(option));
    subcategorySelect.value = Array.from(subcategorySelect.options).some(option => option.value === selected)
        ? selected
        : '';
}

categoryInput.addEventListener('input', filterSubcategories);
categoryInput.addEventListener('change', filterSubcategories);
filterSubcategories();

