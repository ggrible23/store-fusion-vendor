/* =====================================================================
 * ERP Supply Chain & Procurement — shared page helpers (Vendor Panel)
 * ---------------------------------------------------------------------
 * Loaded by every resources/views/procurement/* page at the TOP of its
 * `scripts` section, before the page's inline script.
 *
 * Assumptions: jQuery, SweetAlert2 (`Swal`) and the layout's Firebase /
 * auth globals (`database`, `authRole`, `empVendorId`, `vendorUserId`).
 * Those globals are declared by the layout *after* this file is parsed,
 * so nothing reads them at load time — every access is lazy and guarded.
 *
 * Public API: window.ecProcurement = {
 *   ajax, handleErrors, showError, clearErrors, success, busy, idle,
 *   statusBadge, vendorId, products, bindProductPicker, lineItems, lineForm
 * }
 * ===================================================================== */
(function ($) {
    'use strict';

    var _vendorId = null;
    var _products = null;

    /* Client-side copy of procurement/partials/status-badge.blade.php.
       Blades should render badges server-side; this exists for the odd
       client-side status flip (and future dynamic rows). */
    var STATUS_BADGE = {
        pending: 'warning',
        approved: 'info',
        ordered: 'primary',
        partially_received: 'secondary',
        completed: 'success',
        cancelled: 'danger',
        accepted: 'success',
        rejected: 'danger',
        expired: 'secondary',
        converted: 'primary'
    };

    function num(value) {
        var n = parseFloat(value);
        return isNaN(n) ? 0 : n;
    }

    function money(value) {
        return num(value).toFixed(2);
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function humanize(status) {
        return String(status || '')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    function box($box) {
        return $box && $box.length ? $box : $('.error_top');
    }

    function dialogError(title, html) {
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: title,
                html: html || undefined,
                confirmButtonColor: '#FF6839',
                customClass: { popup: 'ec-swal' }
            });
        } else {
            window.alert(title + (html ? '\n' + html.replace(/<br\s*\/?>/gi, '\n') : ''));
        }
    }

    var ec = {

        /* ------------------------------------------------------------------
         * AJAX — every procurement write goes through here so the CSRF header
         * and the JSON accept header are never forgotten. Returns the jqXHR;
         * errors are deliberately NOT handled (call handleErrors() in .fail()).
         * ------------------------------------------------------------------ */
        ajax: function (url, opts) {
            opts = opts || {};

            var headers = {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            };

            return $.ajax({
                url: url,
                type: String(opts.type || 'POST').toUpperCase(),
                dataType: 'json',
                data: opts.data,
                processData: opts.processData,
                contentType: opts.contentType,
                headers: $.extend(headers, opts.headers || {})
            });
        },

        /* ------------------------------------------------------------------
         * Server-side failures.
         *  - 422 validation: {message, errors: {'field.name': ['msg']}} →
         *    every message is rendered into the error box and we scroll up;
         *    when the page has no error box (status / icon-only screens) the
         *    messages are shown in a dialog instead.
         *  - everything else (409 business rules, 403, 500): Swal error.
         * Always returns `false` so callers can `return ecProcurement.handleErrors(...)`.
         * ------------------------------------------------------------------ */
        handleErrors: function (xhr, $errorBox) {
            var json = (xhr && xhr.responseJSON) || null;

            if (json && json.errors && typeof json.errors === 'object') {
                var $box = box($errorBox);

                if ($box.length) {
                    ec.showError(null, $box, json.errors);
                    return false;
                }

                var lines = [];
                $.each(json.errors, function (field, list) {
                    $.each(list || [], function (i, text) { lines.push(text); });
                });

                dialogError(json.message || 'The given data was invalid.', $.map(lines, escapeHtml).join('<br>'));

                return false;
            }

            dialogError((json && json.message) || 'Something went wrong.');

            return false;
        },

        /* Client-side / flattened error rendering.
             showError('One line.')                 → single message
             showError(null, box, {field: ['a','b']}) → Laravel 422 shape */
        showError: function (message, $errorBox, errors) {
            var $box = box($errorBox);
            $box.html('');

            if (errors) {
                $.each(errors, function (field, list) {
                    $.each(list || [], function (i, text) {
                        $box.append($('<p/>').text(text));
                    });
                });
            } else if (message) {
                $box.append($('<p/>').text(message));
            }

            $box.show();
            window.scrollTo(0, 0);

            return false;
        },

        clearErrors: function ($errorBox) {
            var $box = box($errorBox);
            $box.html('').hide();
            return $box;
        },

        /* ------------------------------------------------------------------
         * Success — toast with the server message, then follow `resp.redirect`
         * (or reload the page when `opts.reload` is set, e.g. status flips).
         * ------------------------------------------------------------------ */
        success: function (resp, opts) {
            opts = opts || {};
            resp = resp || {};

            var finish = function () {
                if (resp.redirect && opts.redirect !== false) {
                    window.location.href = resp.redirect;
                } else if (opts.reload) {
                    window.location.reload();
                } else if (typeof opts.onDone === 'function') {
                    opts.onDone();
                }
            };

            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: resp.message || 'Done',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: opts.timer || 1800,
                    customClass: { popup: 'ec-swal' }
                }).then(finish, finish);
            } else {
                finish();
            }
        },

        /* Loading state for the button that kicked off an AJAX call. */
        busy: function (btn, label) {
            var $btn = $(btn);
            if (!$btn.length) return $btn;
            if ($btn.data('ecHtml') === undefined) $btn.data('ecHtml', $btn.html());
            $btn.prop('disabled', true);
            $btn.html(
                '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>' +
                (label ? ' <span>' + escapeHtml(label) + '</span>' : '')
            );
            return $btn;
        },

        /* Restore the button once the request settles. */
        idle: function (btn) {
            var $btn = $(btn);
            if (!$btn.length) return $btn;
            if ($btn.data('ecHtml') !== undefined) $btn.html($btn.data('ecHtml'));
            $btn.prop('disabled', false);
            return $btn;
        },

        statusBadge: function (status, labels) {
            var cls = STATUS_BADGE[status] || 'secondary';
            var label = (labels && labels[status]) || humanize(status);

            return '<span class="badge badge-' + cls + ' py-2 px-3">' + escapeHtml(label) + '</span>';
        },

        /* ------------------------------------------------------------------
         * Vendor store id (Firestore `vendors` doc) — same lookup the coupons
         * page does: owners resolve by `author`, employees by their store id.
         * ------------------------------------------------------------------ */
        vendorId: function () {
            if (_vendorId) return Promise.resolve(_vendorId);

            try {
                if (typeof database === 'undefined' || typeof authRole === 'undefined') {
                    return Promise.resolve('');
                }

                var ref = (authRole === 'vendor')
                    ? database.collection('vendors').where('author', '==', typeof vendorUserId !== 'undefined' ? vendorUserId : '')
                    : database.collection('vendors').where('id', '==', typeof empVendorId !== 'undefined' ? empVendorId : '');

                return ref.get().then(function (snapshots) {
                    if (!snapshots.empty) _vendorId = snapshots.docs[0].id;
                    return _vendorId;
                }).catch(function () {
                    return '';
                });
            } catch (e) {
                return Promise.resolve('');
            }
        },

        /* ------------------------------------------------------------------
         * Catalog products as Map(nameLower → {id, name, price, variants}).
         * Cached; populates the global `#ec_product_list` datalist when one
         * exists on the page. NEVER rejects — an unavailable Firestore just
         * resolves to an empty map (manual item names still work).
         * ------------------------------------------------------------------ */
        products: function () {
            if (_products) return Promise.resolve(_products);

            var map = new Map();

            var finish = function () {
                _products = map;

                var $list = $('#ec_product_list');
                if ($list.length) {
                    $list.empty();
                    map.forEach(function (product) {
                        $list.append($('<option/>').attr('value', product.name));
                    });
                }

                return map;
            };

            return ec.vendorId().then(function (vendor) {
                if (!vendor || typeof database === 'undefined') return;

                return database.collection('vendor_products')
                    .where('vendorID', '==', vendor)
                    .get()
                    .then(function (snapshot) {
                        snapshot.forEach(function (doc) {
                            var data = doc.data() || {};
                            var name = String(data.name || '').trim();
                            if (!name) return;

                            var attributes = data.item_attribute || {};
                            map.set(name.toLowerCase(), {
                                id: doc.id,
                                name: name,
                                price: parseFloat(data.price || 0),
                                variants: attributes.variants || null
                            });
                        });
                    });
            }).catch(function (err) {
                if (window.console) console.warn('[procurement] products could not be loaded', err);
            }).then(finish);
        },

        /* Single product picker (datalist input + hidden product_id input):
           exact name match → store the id; free text → clear it. */
        bindProductPicker: function (inputSelector, hiddenSelector) {
            var $input = $(inputSelector);
            var $hidden = $(hiddenSelector);
            if (!$input.length) return;

            var sync = function () {
                var key = String($input.val() || '').trim().toLowerCase();
                var hit = (key && _products) ? _products.get(key) : null;
                $hidden.val(hit ? hit.id : '');
            };

            $input.on('input change blur', sync);

            /* Warm the cache so the datalist fills up in the background. */
            ec.products();
        },

        /* ==================================================================
         * Dynamic line-items table (purchase orders + quotations).
         * ================================================================== */
        lineItems: function (config) {
            config = config || {};

            var $tbody = $(config.tbody || '#ec_rows');
            var showTax = config.tax !== false;
            var withDiscount = config.discount !== false;
            var datalistId = config.datalistId || 'ec_product_list';
            var namePlaceholder = config.placeholderName || '';

            var $subtotal = $(config.subtotal || '#sum_subtotal');
            var $tax = $(config.taxTotal || '#sum_tax');
            var $total = $(config.total || '#sum_total');
            var $discount = withDiscount ? $(config.discountInput || '#discount_amount') : $();

            function rowMarkup() {
                return '' +
                    '<tr class="ec-li-row">' +
                        '<td>' +
                            '<input type="text" class="form-control form-control-sm ec-li-name" list="' + datalistId + '" autocomplete="off" placeholder="' + escapeHtml(namePlaceholder) + '">' +
                        '</td>' +
                        '<td class="ec-li-num">' +
                            '<input type="number" class="form-control form-control-sm ec-li-qty" min="1" step="1" value="1">' +
                        '</td>' +
                        '<td class="ec-li-num">' +
                            '<input type="number" class="form-control form-control-sm ec-li-cost" min="0" step="0.01" value="">' +
                        '</td>' +
                        (showTax
                            ? '<td class="ec-li-num"><input type="number" class="form-control form-control-sm ec-li-tax" min="0" max="100" step="0.01" value="0"></td>'
                            : '') +
                        '<td class="text-right ec-li-total">0.00</td>' +
                        '<td class="text-center ec-li-actions">' +
                            '<button type="button" class="ec-act ec-act-danger ec-li-remove" title="' + escapeHtml(config.removeLabel || 'Remove') + '">' +
                                '<i class="mdi mdi-close-circle-outline"></i>' +
                            '</button>' +
                        '</td>' +
                    '</tr>';
            }

            function matchProduct(name) {
                var key = String(name || '').trim().toLowerCase();
                if (!key || !_products) return null;
                return _products.get(key) || null;
            }

            function recalc() {
                var subtotal = 0;
                var tax = 0;

                $tbody.find('tr').each(function () {
                    var $row = $(this);
                    var quantity = Math.max(0, num($row.find('.ec-li-qty').val()));
                    var cost = Math.max(0, num($row.find('.ec-li-cost').val()));
                    var rate = showTax ? Math.max(0, num($row.find('.ec-li-tax').val())) : 0;
                    var line = quantity * cost;

                    subtotal += line;
                    tax += line * rate / 100;

                    $row.find('.ec-li-total').text(money(line));
                });

                var discount = withDiscount ? Math.max(0, num($discount.val())) : 0;
                var total = Math.max(0, subtotal + tax - discount);

                if ($subtotal.length) $subtotal.text(money(subtotal));
                if ($tax.length) $tax.text(money(tax));
                if ($total.length) $total.text(money(total));

                return { subtotal: subtotal, tax: tax, discount: discount, total: total };
            }

            function add(data) {
                data = data || {};

                var $row = $(rowMarkup());
                var name = data.product_name || data.name || '';

                $row.find('.ec-li-name').val(name);
                $row.find('.ec-li-qty').val(data.quantity != null ? data.quantity : 1);
                $row.find('.ec-li-cost').val(data.unit_cost != null ? data.unit_cost : '');
                if (showTax) $row.find('.ec-li-tax').val(data.tax_rate != null ? data.tax_rate : 0);
                if (data.product_id) $row.attr('data-product-id', data.product_id);
                if (data.variant_id) $row.attr('data-variant-id', data.variant_id);

                $tbody.append($row);
                recalc();

                return $row;
            }

            /* Delegated row events — they keep working for rows added later. */
            $tbody.on('input', '.ec-li-qty, .ec-li-cost, .ec-li-tax', function () {
                if ($(this).hasClass('ec-li-cost')) $(this).removeAttr('data-auto');
                recalc();
            });

            $tbody.on('change', '.ec-li-cost', recalc);

            $tbody.on('input', '.ec-li-name', function () {
                var hit = matchProduct(this.value);
                var $row = $(this).closest('tr');

                if (hit) $row.attr('data-product-id', hit.id);
                else $row.removeAttr('data-product-id');
            });

            /* Picking a catalog product fills the unit cost from its price
               (unless the user typed their own cost first). */
            $tbody.on('change', '.ec-li-name', function () {
                var hit = matchProduct(this.value);
                var $row = $(this).closest('tr');
                var $cost = $row.find('.ec-li-cost');

                if (!hit) {
                    $row.removeAttr('data-product-id');
                    recalc();
                    return;
                }

                $row.attr('data-product-id', hit.id);

                if (!$cost.val() || $cost.attr('data-auto') === '1') {
                    $cost.val(hit.price != null ? hit.price : '').attr('data-auto', '1');
                }

                recalc();
            });

            $tbody.on('click', '.ec-li-remove', function () {
                $(this).closest('tr').remove();
                recalc();
            });

            $discount.on('input change', recalc);

            /* Warm the catalog so `#ec_product_list` fills up. */
            ec.products();

            recalc();

            return {
                add: add,
                seed: function (items) {
                    $.each(items || [], function (i, item) { add(item); });
                    recalc();
                },
                collect: function () {
                    var rows = [];

                    $tbody.find('tr').each(function () {
                        var $row = $(this);
                        var name = String($row.find('.ec-li-name').val() || '').trim();
                        if (!name) return;

                        rows.push({
                            product_id: $row.attr('data-product-id') || null,
                            variant_id: $row.attr('data-variant-id') || null,
                            product_name: name,
                            quantity: Math.max(1, Math.round(num($row.find('.ec-li-qty').val()))),
                            unit_cost: Math.max(0, num($row.find('.ec-li-cost').val())),
                            tax_rate: showTax ? Math.max(0, num($row.find('.ec-li-tax').val())) : 0
                        });
                    });

                    return rows;
                },
                /* A row where a cost was typed but the name is still blank. */
                hasIncomplete: function () {
                    var incomplete = false;

                    $tbody.find('tr').each(function () {
                        var $row = $(this);
                        var named = String($row.find('.ec-li-name').val() || '').trim() !== '';
                        var costed = String($row.find('.ec-li-cost').val() || '').trim() !== '';
                        if (!named && costed) incomplete = true;
                    });

                    return incomplete;
                },
                count: function () { return $tbody.find('tr').length; },
                recalc: recalc
            };
        },

        /* ------------------------------------------------------------------
         * Submit glue shared by the purchase-order and quotation forms:
         * validate → collect line items → POST/PUT → toast → redirect.
         *
         * cfg = {
         *   submit:      '.save_po_btn',       // button selector
         *   actionUrl:   '/procurement/orders',
         *   method:      'POST',
         *   manager:     lineItemsInstance,
         *   validate:    function () { return 'error message' | null; },
         *   fields:      function () { return {…payload without items…}; },
         *   labels:      {items, incomplete, loading},
         *   errorBox:    '.error_top',
         *   reload:      false                  // reload instead of redirect
         * }
         * ------------------------------------------------------------------ */
        lineForm: function (cfg) {
            cfg = cfg || {};

            var labels = cfg.labels || {};
            var $btn = $(cfg.submit);
            var $errorBox = $(cfg.errorBox || '.error_top');

            $btn.on('click', function () {
                ec.clearErrors($errorBox);

                if (!cfg.manager) return;

                var items = cfg.manager.collect();

                if (!items.length) {
                    ec.showError(labels.items || 'Add at least one item.', $errorBox);
                    return;
                }

                if (cfg.manager.hasIncomplete()) {
                    ec.showError(labels.incomplete || 'Enter a name for every line item.', $errorBox);
                    return;
                }

                if (typeof cfg.validate === 'function') {
                    var problem = cfg.validate();
                    if (problem) {
                        ec.showError(problem, $errorBox);
                        return;
                    }
                }

                var payload = $.extend({}, typeof cfg.fields === 'function' ? cfg.fields() : {}, { items: items });

                ec.busy($btn, labels.loading || 'Loading...');

                ec.ajax(cfg.actionUrl, { type: cfg.method || 'POST', data: payload })
                    .done(function (resp) {
                        ec.idle($btn);
                        ec.success(resp, { reload: !!cfg.reload });
                    })
                    .fail(function (xhr) {
                        ec.idle($btn);
                        ec.handleErrors(xhr, $errorBox);
                    });
            });
        },

        money: money
    };

    window.ecProcurement = ec;
})(jQuery);
