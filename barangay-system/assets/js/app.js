/* Barangay System — small helpers used on every page. No external libraries. */
(function () {
    'use strict';

    // ── Menu button on phones and small tablets ─────────────────────────────
    var toggle = document.getElementById('navToggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    function setMenu(open) {
        if (!sidebar) return;
        document.body.classList.toggle('menu-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) backdrop.hidden = !open;
    }
    if (toggle) toggle.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
    if (backdrop) backdrop.addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });

    // ── Show / hide password ────────────────────────────────────────────────
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // ── Jump to the first field with an error ───────────────────────────────
    var firstError = document.querySelector('.is-invalid, .field-error-anchor');
    if (firstError) {
        firstError.scrollIntoView({ block: 'center' });
        if (firstError.focus && firstError.classList.contains('is-invalid')) firstError.focus({ preventScroll: true });
    }

    // ── Stop double submits (e.g. clicking Save twice) ──────────────────────
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;
            if (form.dataset.submitting) { e.preventDefault(); return; }
            form.dataset.submitting = '1';
            setTimeout(function () { delete form.dataset.submitting; }, 4000);
        });
    });

    // ── Resident picker (search as you type) ────────────────────────────────
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    document.querySelectorAll('.resident-picker').forEach(function (picker) {
        var input = picker.querySelector('.picker-input');
        var hidden = picker.querySelector('.picker-value');
        var list = picker.querySelector('.picker-results');
        var chosen = picker.querySelector('.picker-selected');
        var url = picker.getAttribute('data-lookup');
        var fill = picker.getAttribute('data-fill-address');
        var timer = null, seq = 0, items = [], active = -1;

        function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }
        function highlight(i) {
            var opts = list.querySelectorAll('[role="option"]');
            opts.forEach(function (o, n) { o.classList.toggle('active', n === i); o.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
            active = i;
            if (opts[i]) opts[i].scrollIntoView({ block: 'nearest' });
        }
        function choose(r) {
            hidden.value = r.id;
            input.value = r.name;
            input.classList.remove('is-invalid');
            chosen.textContent = '✓ ' + r.name + ' · ' + r.age + ' yrs · ' + r.address;
            if (fill) {
                var target = document.querySelector(fill);
                if (target && !target.value) target.value = r.address;
            }
            close();
        }
        function render() {
            if (!items.length) {
                list.innerHTML = '<div class="picker-empty">No residents found. Check the spelling, or add the resident first.</div>';
            } else {
                list.innerHTML = items.map(function (r, i) {
                    return '<div role="option" id="' + picker.id + '_opt' + i + '" data-i="' + i + '">'
                        + '<strong>' + esc(r.name) + '</strong>'
                        + '<span class="picker-meta">' + esc(r.age) + ' yrs · ' + esc(r.sex) + ' · ' + esc(r.address)
                        + (r.household ? ' · Household #' + esc(r.household) : '')
                        + (r.status !== 'Active' ? ' · ' + esc(r.status) : '') + '</span></div>';
                }).join('');
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        }
        function search() {
            var q = input.value.trim();
            if (q.length < 2) { close(); return; }
            var mine = ++seq;
            fetch(url + '&q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : []; })
                .then(function (data) { if (mine === seq) { items = Array.isArray(data) ? data : []; render(); } })
                .catch(function () { /* offline or session ended: leave the list closed */ });
        }

        input.addEventListener('input', function () {
            hidden.value = '';
            chosen.textContent = '';
            clearTimeout(timer);
            timer = setTimeout(search, 200);
        });
        input.addEventListener('keydown', function (e) {
            if (list.hidden) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); highlight(Math.min(active + 1, items.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(Math.max(active - 1, 0)); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(items[active]); }
            else if (e.key === 'Escape') { close(); }
        });
        list.addEventListener('mousedown', function (e) {
            var opt = e.target.closest('[role="option"]');
            if (opt) { e.preventDefault(); choose(items[+opt.getAttribute('data-i')]); }
        });
        input.addEventListener('blur', function () { setTimeout(close, 150); });
    });
})();
