<script>
(function () {
    function getForms() {
        return Array.prototype.slice.call(document.querySelectorAll('form.js-bulk-delete-form'));
    }
    function getBoxes(formId) {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('.js-row-check[form="' + formId + '"]'));
        if (!boxes.length) boxes = Array.prototype.slice.call(document.querySelectorAll('.js-row-check'));
        return boxes;
    }
    function getSelectAll(formId) {
        return document.querySelector('.js-select-all[form="' + formId + '"]') || document.querySelector('.js-select-all');
    }
    function refresh(form) {
        var formId = form.id;
        var boxes = getBoxes(formId);
        var selectAll = getSelectAll(formId);
        var btn = form.querySelector('.js-bulk-delete-btn');
        var countEl = form.querySelector('.js-selected-count');
        var n = 0;
        boxes.forEach(function (cb) { if (cb.checked) n++; });
        if (countEl) countEl.textContent = n;
        if (btn) btn.disabled = n === 0;
        if (selectAll) {
            var total = boxes.length;
            selectAll.checked = total > 0 && n === total;
            selectAll.indeterminate = n > 0 && n < total;
        }
        return n;
    }
    function bind(form) {
        if (!form || form.dataset.bulkBound === '1') return;
        form.dataset.bulkBound = '1';
        var formId = form.id;
        var selectAll = getSelectAll(formId);
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                var checked = selectAll.checked;
                getBoxes(formId).forEach(function (cb) { cb.checked = checked; });
                refresh(form);
            });
        }
        getBoxes(formId).forEach(function (cb) {
            cb.addEventListener('change', function () { refresh(form); });
        });
        form.addEventListener('submit', function (e) {
            var n = refresh(form);
            if (n === 0) { e.preventDefault(); return; }
            if (!confirm('Delete ' + n + ' selected record(s)? Only eligible records will be deleted.')) {
                e.preventDefault();
            }
        });
        refresh(form);
    }
    function init() { getForms().forEach(bind); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    document.addEventListener('change', function (e) {
        var t = e.target;
        if (t && t.classList && (t.classList.contains('js-row-check') || t.classList.contains('js-select-all'))) {
            getForms().forEach(refresh);
        }
    });
})();
</script>
