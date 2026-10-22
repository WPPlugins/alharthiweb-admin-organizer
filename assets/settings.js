(function () {
    'use strict';
    var config = window.AlhwaoSettings;
    var form = document.getElementById('alhwao-settings-form');
    if (!form || !config) return;
    document.querySelectorAll('.alhwao-js-only').forEach(function (el) { el.hidden = false; });
    var rows = Array.from(form.querySelectorAll('.alhwao-row'));
    var groupName = document.getElementById('alhwao-group-name');
    var preview = document.getElementById('alhwao-preview-items');
    var dirty = new Set();
    function text(tag, content) { var node = document.createElement(tag); node.textContent = content; return node; }
    function update() {
        preview.replaceChildren();
        var enabled = form.querySelector('input[type="checkbox"]').checked;
        (enabled ? ['main', 'system'] : ['main']).forEach(function (target) {
            preview.appendChild(text('h3', target === 'main' ? config.direct : groupName.value));
            var list = document.createElement('ul');
            rows.filter(function (row) { return !row.dataset.submenu; }).concat(rows.filter(function (row) { return row.dataset.submenu; })).forEach(function (row) {
                var select = row.querySelector('select');
                select.querySelector('[value="system"]').textContent = groupName.value;
                if ((!enabled && !row.dataset.submenu) || (enabled && select.value === target)) list.appendChild(text('li', row.dataset.label));
            });
            if (!list.children.length) list.appendChild(text('li', config.empty));
            preview.appendChild(list);
        });
    }
    document.querySelectorAll('[data-alhwao-unsaved]').forEach(function (editor) {
        var baseline = JSON.stringify(Array.from(new FormData(editor).entries()));
        function changed() {
            if (JSON.stringify(Array.from(new FormData(editor).entries())) === baseline) dirty.delete(editor);
            else dirty.add(editor);
            document.getElementById('alhwao-save-state').textContent = dirty.size ? config.unsaved : '';
        }
        editor.addEventListener('input', changed);
        editor.addEventListener('change', changed);
        editor.addEventListener('submit', function () { dirty.delete(editor); });
    });
    window.addEventListener('beforeunload', function (event) { if (dirty.size) { event.preventDefault(); event.returnValue = ''; } });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    document.getElementById('alhwao-search').addEventListener('input', function (event) {
        var value = event.target.value.trim().toLocaleLowerCase();
        rows.forEach(function (row) {
            row.hidden = !row.dataset.label.toLocaleLowerCase().includes(value);
            if (value && !row.hidden && row.dataset.submenu) row.closest('details').open = true;
        });
        form.querySelectorAll('.alhwao-submenus').forEach(function (details) {
            details.hidden = Boolean(value) && !Array.from(details.querySelectorAll('.alhwao-row')).some(function (row) { return !row.hidden; });
            if (value && !details.hidden) {
                var child = details.querySelector('[data-parent]');
                var parent = child && document.getElementById('alhwao-' + child.dataset.parent);
                if (parent) parent.closest('.alhwao-row').hidden = false;
            }
        });
        document.getElementById('alhwao-empty').hidden = rows.some(function (row) { return !row.hidden; });
    });
    document.querySelectorAll('[data-alhwao-preset]').forEach(function (button) {
        button.addEventListener('click', function () {
            rows.forEach(function (row) { row.querySelector('select').value = button.dataset.alhwaoPreset === 'main' ? (row.dataset.submenu ? '__parent' : 'main') : row.dataset.default; });
            form.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    update();
}());
