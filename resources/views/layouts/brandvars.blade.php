{{-- Panel accent as CSS variables for pages that do not extend layouts/app (subscription /
     payment / maintenance pages). style.css paints .btn-primary, links, badges… from
     --admin-panel-color; without these variables those pages render transparent buttons.
     Source of truth is Firestore globalSettings.store_panel_color, mirrored into the
     store_panel_color cookie by the login page. --}}
@php
    $ec_hex = ltrim($_COOKIE['store_panel_color'] ?? '#844AEF', '#');
    if (strlen($ec_hex) === 3) { $ec_hex = $ec_hex[0].$ec_hex[0].$ec_hex[1].$ec_hex[1].$ec_hex[2].$ec_hex[2]; }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $ec_hex)) { $ec_hex = '844AEF'; }
    $ec_r = hexdec(substr($ec_hex, 0, 2)); $ec_g = hexdec(substr($ec_hex, 2, 2)); $ec_b = hexdec(substr($ec_hex, 4, 2));
    $ec_contrast = (($ec_r * 299 + $ec_g * 587 + $ec_b * 114) / 1000) >= 150 ? '#1f2937' : '#ffffff';
@endphp
<style>
    :root {
        --admin-panel-color: {{ '#'.$ec_hex }};
        --admin-panel-rgb: {{ "$ec_r, $ec_g, $ec_b" }};
        --admin-panel-contrast: {{ $ec_contrast }};
    }
</style>
