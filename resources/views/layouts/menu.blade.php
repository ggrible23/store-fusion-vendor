<div class="sidebar-search">
    <input type="text" id="sideBarSearchInput" placeholder="{{trans('lang.search_menu')}}" autocomplete="one-time-code" onkeyup="filterMenu()">
</div>
<nav class="sidebar-nav">
    {{-- Only the dashboard entry is static: layouts/app.blade.php appends the rest of the
         menu (#sidebarnav) at runtime from the vendor / employee role and the Firestore
         feature flags (ads, self delivery, employee management…). --}}
    <ul id="sidebarnav">
        <li><a class="waves-effect waves-dark" href="{!! url('dashboard') !!}" aria-expanded="false">
                <i class="mdi mdi-home"></i>
                <span class="hide-menu">{{ trans('lang.dashboard') }}</span>
            </a>
        </li>
    </ul>
    <p class="web_version"></p>
</nav>
<script>
    function filterMenu() {
        const searchInput = document.getElementById('sideBarSearchInput').value.toLowerCase();
        const banners = document.getElementById('sidebarnav').getElementsByTagName('li');
        for (let i = 0; i < banners.length; i++) {
            const item = banners[i];
            const itemText = item.textContent.toLowerCase();
            if (itemText.indexOf(searchInput) === -1) {
                item.style.display = 'none';
            } else {
                item.style.display = '';
            }
        }
    }

    // Mini-sidebar hover flyout. When the rail is collapsed the labels are hidden,
    // so hovering an item pops a fixed panel with its label and submenu links.
    // Only `top` is set here — the horizontal edge comes from CSS, which flips the
    // panel to the other side of the rail under [dir="rtl"].
    // Menu items are appended asynchronously here, so the hover is delegated from
    // #sidebarnav instead of bound per <li> at load.
    window.addEventListener('load', function () {
        var panel = document.createElement('div');
        panel.id = 'mini-hover-panel';
        document.body.appendChild(panel);
        var hideTimer;
        var nav = document.getElementById('sidebarnav');
        if (!nav) return;

        function showPanel(li) {
            clearTimeout(hideTimer);
            var rect = li.getBoundingClientRect();
            var labelEl = li.querySelector('a .hide-menu');
            var label = labelEl ? labelEl.textContent.trim() : '';
            // :scope pins this to `li`'s own children — without it the parent <a>
            // also matches and shows up as a duplicate first row.
            var subLinks = li.querySelectorAll(':scope > ul > li > a');
            var hasSub = subLinks.length > 0;

            var html = '<div class="mhp-label' + (hasSub ? ' has-sub' : '') + '">' + label + '</div>';
            subLinks.forEach(function (a) {
                html += '<a class="mhp-link" href="' + (a.getAttribute('href') || '#') + '">' +
                            a.textContent.trim() +
                        '</a>';
            });
            panel.innerHTML = html;

            panel.style.top = rect.top + 'px';
            panel.style.display = 'block';

            // Nudge back up if the panel would run past the bottom of the viewport.
            var pr = panel.getBoundingClientRect();
            if (pr.bottom > window.innerHeight - 10) {
                var adjusted = window.innerHeight - pr.height - 10;
                panel.style.top = (adjusted < 10 ? 10 : adjusted) + 'px';
            }
        }

        var current = null;
        nav.addEventListener('mouseover', function (e) {
            if (!document.body.classList.contains('mini-sidebar')) return;
            var li = e.target.closest('#sidebarnav > li');
            if (!li || li === current) return;
            current = li;
            showPanel(li);
        });
        nav.addEventListener('mouseleave', function () {
            current = null;
            hideTimer = setTimeout(function () { panel.style.display = 'none'; }, 130);
        });

        panel.addEventListener('mouseenter', function () { clearTimeout(hideTimer); });
        panel.addEventListener('mouseleave', function () {
            current = null;
            hideTimer = setTimeout(function () { panel.style.display = 'none'; }, 130);
        });
    });
</script>
