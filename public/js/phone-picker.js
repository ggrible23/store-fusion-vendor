/* ============================================================================
   Admin — phone country-code picker
   Country-code picker (ql-cc*): a flag+code
   button joined to the phone input, opening a searchable flag/name/code list.
   Wraps an existing <select> (hidden) so all save/default-country logic that
   reads or sets the select keeps working unchanged.
   ========================================================================== */
(function () {
    'use strict';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    var flagUrl = function (iso) { return 'https://flagcdn.com/w20/' + String(iso).toLowerCase() + '.png'; };

    // Read countries out of the wrapped select's options (skips empty placeholder).
    // iso = option value; phone = phoneCode | data-phonecode | data-phone; name = data-name | cleaned text.
    function readCountries(select) {
        return Array.prototype.slice.call(select.options)
            .filter(function (o) { return o.value; })
            .map(function (o) {
                var phone = o.getAttribute('phoneCode') || o.getAttribute('data-phonecode') || o.getAttribute('data-phone') || '';
                var name = o.getAttribute('data-name') || String(o.text).replace(/^\s*\+?\d+\s*/, '').replace(/\s*\(\+\d+\)\s*$/, '').trim();
                return { iso: o.value, phone: String(phone).replace(/^\+/, ''), name: name };
            });
    }

    function bindToSelect(select, opts) {
        opts = opts || {};
        if (!select || select._ppBound) return select && select._ppBound;
        var list = readCountries(select);

        var host = document.createElement('div');
        host.className = 'ql-cc';
        host.innerHTML = '<button type="button" class="ql-cc-btn">'
            + '<img alt=""><span class="cc"></span><i class="mdi mdi-chevron-down"></i></button>'
            + '<div class="ql-cc-menu" style="display:none">'
            + '<input type="text" class="ql-cc-search" placeholder="' + esc(opts.searchPlaceholder || 'Search country…') + '">'
            + '<div class="ql-cc-list"></div></div>';
        select.parentNode.insertBefore(host, select);
        select.classList.add('ql-cc-native');   // visually hidden, still form-readable

        var btn = host.querySelector('.ql-cc-btn'), menu = host.querySelector('.ql-cc-menu');
        var listEl = host.querySelector('.ql-cc-list'), search = host.querySelector('.ql-cc-search');

        function current() {
            return list.find(function (c) { return c.iso === select.value; }) || null;
        }
        function refreshBtn() {
            var c = current();
            var img = btn.querySelector('img');
            // Keep the img hidden until the flag actually loads — no broken-image glyph.
            img.style.display = 'none';
            if (c) {
                img.onload = function () { img.style.display = ''; };
                img.onerror = function () { img.style.display = 'none'; };
                img.src = flagUrl(c.iso);
            } else {
                img.removeAttribute('src');
            }
            btn.querySelector('.cc').textContent = c ? ('+' + c.phone) : '—';
            btn.disabled = select.disabled;
        }
        function render(filter) {
            var f = String(filter || '').toLowerCase();
            listEl.innerHTML = list
                .filter(function (c) { return !f || c.name.toLowerCase().indexOf(f) !== -1 || ('+' + c.phone).indexOf(f) !== -1; })
                .slice(0, 250)
                .map(function (c) {
                    return '<div class="ql-cc-item' + (c.iso === select.value ? ' is-active' : '') + '" data-iso="' + esc(c.iso) + '">'
                        + '<img src="' + flagUrl(c.iso) + '" loading="lazy" alt="" onerror="this.style.visibility=\'hidden\'">'
                        + '<span class="nm">' + esc(c.name) + '</span>'
                        + '<span class="cd">+' + esc(c.phone) + '</span></div>';
                }).join('') || '<div class="ql-cc-empty">No match</div>';
        }
        function close() { menu.style.display = 'none'; }

        btn.addEventListener('click', function () {
            if (select.disabled) return;
            var open = menu.style.display !== 'none';
            if (open) { close(); return; }
            menu.style.display = '';
            search.value = '';
            render('');
            // Open upward when the viewport below can't fit the menu (e.g. the
            // register page, where the phone field sits near the page bottom —
            // dropping down there stretched the page past the split panels).
            menu.classList.remove('ql-cc-up');
            var rect = host.getBoundingClientRect();
            var menuH = menu.offsetHeight || 320;
            if (window.innerHeight - rect.bottom < menuH + 12 && rect.top > menuH + 12) {
                menu.classList.add('ql-cc-up');
            }
            search.focus();
        });
        search.addEventListener('input', function () { render(search.value); });
        listEl.addEventListener('click', function (e) {
            var it = e.target.closest ? e.target.closest('.ql-cc-item') : null;
            if (!it) return;
            select.value = it.getAttribute('data-iso');
            close();
            refreshBtn();
            // Notify existing listeners (jQuery included) that the value changed.
            if (window.jQuery) window.jQuery(select).trigger('change');
            else select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest || !host.contains(e.target)) close();
        });
        // External code sets the select (defaults from Firestore, edit-page load, …).
        select.addEventListener('change', refreshBtn);
        if (window.jQuery) window.jQuery(select).on('change', refreshBtn);

        refreshBtn();
        var api = {
            refresh: function () { list = readCountries(select); refreshBtn(); },
            host: host,
        };
        select._ppBound = api;
        return api;
    }

    window.PhonePicker = { bindToSelect: bindToSelect, flagUrl: flagUrl };
})();
