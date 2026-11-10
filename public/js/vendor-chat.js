/*
 * Vendor ↔ customer chat — Restaurant Panel side.
 *
 * Polling contract (shared with the customer-facing app):
 *   - thread      GET messages/{id}/messages?after={lastId}  every 4s
 *   - sidebar     GET messages/data/conversations             every 10s
 * Both pause while document.hidden and resume immediately when visible, and
 * never overlap (per-request in-flight guards).
 *
 * Security note: every dynamic string (message bodies, customer names, photo
 * alt text, previews) is written with jQuery .text() / textContent — never
 * string-built HTML.
 */
(function ($) {
    'use strict';

    var FALLBACK_ERROR = 'Message could not be sent. Please try again.';
    var MESSAGE_POLL_MS = 4000;
    var CONVERSATION_POLL_MS = 10000;
    var SEEN_REFRESH_MS = 15000;
    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function clockNow() {
        var d = new Date();
        return pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    /** "12 Nov 2026" — the day part of the server's created_at_label. */
    function todayLabel() {
        var d = new Date();
        return pad(d.getDate()) + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
    }

    function dayOf(label) {
        return String(label || '').split(',')[0].trim();
    }

    function trim(s) {
        return String(s == null ? '' : s).replace(/^\s+|\s+$/g, '');
    }

    function truncate(s, max) {
        s = String(s == null ? '' : s);
        return s.length > max ? s.slice(0, max) + '…' : s;
    }

    function Chat($root) {
        this.$root = $root;
        this.cfg = {
            conversation: parseInt($root.attr('data-conversation'), 10) || 0,
            conversationsUrl: $root.attr('data-url-conversations') || '',
            messagesUrl: $root.attr('data-url-messages-template') || '',
            sendUrl: $root.attr('data-url-send-template') || '',
            readUrl: $root.attr('data-url-read-template') || '',
            // Falls back to the layout's CSRF meta in case the wrapper token is
            // ever empty (both are csrf_token() for the same session).
            csrf: $root.attr('data-csrf') || $('meta[name="csrf-token"]').attr('content') || '',
            myType: $root.attr('data-my-type') || 'vendor',
            msgEmpty: $root.attr('data-msg-empty') || '',
            msgLoading: $root.attr('data-msg-loading') || '',
            msgError: $root.attr('data-msg-error') || FALLBACK_ERROR,
            labelUnread: $root.attr('data-label-unread') || 'unread',
            emptyList: $root.attr('data-empty-list') || '',
            emptyListSub: $root.attr('data-empty-list-sub') || ''
        };

        this.$list = $root.find('.ec-chat__list').first();
        this.$body = $root.find('.ec-chat__body').first();
        this.$input = $root.find('.ec-chat__input').first();
        this.$send = $root.find('.ec-chat__send').first();
        this.$error = $root.find('.ec-chat__error').first();
        this.$loading = $root.find('.ec-chat__loading').first();
        this.$emptyThread = $root.find('.ec-chat__empty--thread').first();

        this.conversationId = this.cfg.conversation;
        this.lastId = 0;
        this.rendered = {};        // server message id -> node
        this.unseenMine = [];      // own message ids still without a tick
        this.lastDateDay = null;
        this.tempSeq = 0;
        this.lastSeenRefresh = 0;

        this.busyMessages = false;
        this.busyConversations = false;
        this.sending = false;
        this.readInFlight = false;

        this.bind();
        this.startTimers();

        if (this.conversationId) {
            this.openThread(this.conversationId, true);
        }

        this.fetchConversations();
    }

    Chat.prototype.headers = function () {
        return {
            'X-CSRF-TOKEN': this.cfg.csrf,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
    };

    Chat.prototype.threadUrl = function (template) {
        return String(template).replace('__ID__', this.conversationId);
    };

    Chat.prototype.bind = function () {
        var self = this;

        // Send: button, Enter (Shift+Enter keeps the newline).
        this.$send.on('click', function (e) {
            e.preventDefault();
            self.send();
        });

        this.$input.on('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.altKey && !e.ctrlKey && !e.metaKey) {
                e.preventDefault();
                self.send();
            }
        });

        // Auto-grow the composer.
        this.$input.on('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 132) + 'px';
            self.hideError();
        });

        // Client-side conversation search.
        this.$root.find('#ec-conv-search').on('input', function () {
            var q = trim(this.value).toLowerCase();
            self.$list.children('.ec-conv').each(function () {
                var $el = $(this);
                var hay = (($el.attr('data-name') || '') + ' ' + $el.find('.ec-conv__name').text()).toLowerCase();
                $el.toggle(!q || hay.indexOf(q) !== -1);
            });
        });

        // Mobile back button returns to the list pane.
        this.$root.find('.ec-chat__back').on('click', function (e) {
            e.preventDefault();
            self.$root.removeClass('ec-chat--active');
        });

        // Pause while hidden, refresh straight away when the tab returns.
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                return;
            }
            self.fetchConversations();
            if (self.conversationId) {
                self.fetchMessages(false);
            }
        });
    };

    Chat.prototype.startTimers = function () {
        var self = this;

        setInterval(function () {
            if (document.hidden || !self.conversationId) {
                return;
            }
            self.fetchMessages(false);
        }, MESSAGE_POLL_MS);

        setInterval(function () {
            if (document.hidden) {
                return;
            }
            self.fetchConversations();
        }, CONVERSATION_POLL_MS);
    };

    /* ── Thread ─────────────────────────────────────────────────────── */

    Chat.prototype.openThread = function (id, showLoading) {
        id = parseInt(id, 10);
        if (!id) {
            return;
        }

        this.conversationId = id;
        this.lastId = 0;
        this.rendered = {};
        this.unseenMine = [];
        this.lastDateDay = null;

        this.$body.find('.ec-msg, .ec-chat__date').remove();
        this.hideError();
        this.$emptyThread.addClass('d-none');

        this.$root.find('.ec-conv').removeClass('is-active');
        this.$root.find('.ec-conv[data-id="' + id + '"]').addClass('is-active');
        this.$root.addClass('ec-chat--active');

        if (showLoading) {
            this.$loading
                .removeClass('d-none')
                .show()
                .find('.ec-chat__loading-label')
                .text(this.cfg.msgLoading);
        }

        this.fetchMessages(true);
    };

    Chat.prototype.fetchMessages = function (initial) {
        var self = this;

        if (!this.conversationId || this.busyMessages || this.sending || document.hidden) {
            return;
        }

        // Steady state polls from the last id we know. Own messages the customer
        // has not read yet are re-checked occasionally (bounded by
        // SEEN_REFRESH_MS) by asking for everything after that id instead, so
        // the ✓✓ can appear without a full thread reload — still an `after`
        // filter, so the shared endpoint contract holds.
        var after = this.lastId;
        if (this.unseenMine.length && (Date.now() - this.lastSeenRefresh) > SEEN_REFRESH_MS) {
            after = Math.min.apply(null, this.unseenMine) - 1;
            this.lastSeenRefresh = Date.now();
        }

        this.busyMessages = true;

        $.ajax({
            url: this.threadUrl(this.cfg.messagesUrl),
            method: 'GET',
            data: after > 0 ? { after: after } : {},
            headers: this.headers(),
            dataType: 'json'
        }).done(function (res) {
            if (!self.conversationId) {
                return;
            }
            self.$loading.hide();
            self.applyMessages(res || {}, !!initial);

            if ((res && res.unread) > 0) {
                self.markRead();
            }
        }).fail(function () {
            // A failed first load must not leave the spinner spinning forever.
            if (initial) {
                self.$loading.hide();
                self.$emptyThread.find('.ec-chat__empty-text').text(self.cfg.msgEmpty);
                self.$emptyThread.removeClass('d-none');
            }
        }).always(function () {
            self.busyMessages = false;
        });
    };

    Chat.prototype.applyMessages = function (res, reset) {
        var self = this;
        var list = res.messages || [];

        if (reset) {
            this.$body.find('.ec-msg, .ec-chat__date').remove();
            this.rendered = {};
            this.unseenMine = [];
            this.lastDateDay = null;
        }

        var maxId = this.lastId;

        list.forEach(function (m) {
            var id = parseInt(m.id, 10) || 0;
            var node = id ? self.rendered[id] : null;

            if (node && node.length) {
                self.paintSeen(node, m);
            } else {
                self.appendMessage(m);
            }

            if (id > maxId) {
                maxId = id;
            }

            var mine = m.mine === true || m.sender_type === self.cfg.myType;
            var pos = self.unseenMine.indexOf(id);
            if (mine && id && !m.seen && pos === -1) {
                self.unseenMine.push(id);
            } else if (mine && m.seen && pos !== -1) {
                self.unseenMine.splice(pos, 1);
            }
        });

        this.lastId = maxId;

        if (reset) {
            var empty = this.$body.find('.ec-msg').length === 0;
            this.$emptyThread.find('.ec-chat__empty-text').text(this.cfg.msgEmpty);
            this.$emptyThread.toggleClass('d-none', empty);
            if (empty) {
                this.$loading.hide();
            }
            this.scrollToBottom(true);
        }
    };

    Chat.prototype.appendMessage = function (m) {
        var self = this;
        var mine = m.mine === true || m.sender_type === this.cfg.myType;
        var labelDay = dayOf(m.created_at_label);

        if (labelDay && labelDay !== this.lastDateDay) {
            this.lastDateDay = labelDay;
            $('<div class="ec-chat__date"></div>').text(labelDay).appendTo(this.$body);
        }

        var $msg = $('<div class="ec-msg"></div>').addClass(mine ? 'ec-msg--mine' : 'ec-msg--theirs');
        var id = parseInt(m.id, 10) || 0;

        if (id) {
            $msg.attr('data-id', id);
        } else if (m.tempId) {
            $msg.attr('data-temp', m.tempId);
        }

        var $bubble = $('<div class="ec-msg__bubble"></div>');
        $('<div class="ec-msg__text"></div>').text(String(m.body == null ? '' : m.body)).appendTo($bubble);

        var $meta = $('<div class="ec-msg__meta"></div>');
        $('<span class="ec-msg__time"></span>').text(String(m.time || '')).appendTo($meta);
        if (mine && m.seen) {
            $('<span class="ec-msg__seen"></span>').text('✓✓').appendTo($meta);
        }
        $bubble.append($meta);
        $msg.append($bubble).appendTo(this.$body);

        // A first message arriving over the poll retires the empty state.
        this.$emptyThread.addClass('d-none');

        if (id) {
            this.rendered[id] = $msg;
        }

        this.scrollToBottom(false);
    };

    /** Refresh the ✓✓ on a message we already rendered. */
    Chat.prototype.paintSeen = function ($msg, m) {
        var mine = m.mine === true || m.sender_type === this.cfg.myType;
        if (!mine) {
            return;
        }

        var $meta = $msg.find('.ec-msg__meta').first();
        var $seen = $meta.find('.ec-msg__seen');

        if (m.seen && !$seen.length) {
            $('<span class="ec-msg__seen"></span>').text('✓✓').appendTo($meta);
        } else if (!m.seen && $seen.length) {
            $seen.remove();
        }
    };

    Chat.prototype.scrollToBottom = function (force) {
        var el = this.$body[0];
        if (!el) {
            return;
        }
        var nearBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 140;
        if (force || nearBottom) {
            el.scrollTop = el.scrollHeight;
        }
    };

    Chat.prototype.markRead = function () {
        var self = this;

        if (!this.conversationId || this.readInFlight) {
            return;
        }

        this.readInFlight = true;

        $.ajax({
            url: this.threadUrl(this.cfg.readUrl),
            method: 'POST',
            headers: this.headers(),
            dataType: 'json'
        }).done(function () {
            // The customer's messages are read now — drop this thread's badge and
            // take it out of the page-head total in the same beat.
            var $badge = self.$list
                .children('.ec-conv[data-id="' + self.conversationId + '"]')
                .find('.ec-conv__badge')
                .first();
            var cleared = parseInt($badge.text(), 10) || 0;

            self.setBadge(self.conversationId, 0);

            if (cleared > 0) {
                self.shiftUnreadTotal(-cleared);
            }
        }).always(function () {
            self.readInFlight = false;
        });
    };

    /* ── Sending ────────────────────────────────────────────────────── */

    Chat.prototype.send = function () {
        var self = this;
        var text = trim(this.$input.val());

        if (!text || this.sending || !this.conversationId) {
            return;
        }

        if (text.length > 2000) {
            this.showError(this.cfg.msgError);
            return;
        }

        this.hideError();
        this.sending = true;
        this.$send.prop('disabled', true).attr('aria-busy', 'true');
        var sendHtml = this.$send.html();
        this.$send.html('<span class="ec-chat__spinner ec-chat__spinner--on"></span>');

        // Optimistic bubble; reconciled (or dropped) once the server answers.
        var tempId = 't' + (++this.tempSeq);
        this.appendMessage({
            id: 0,
            tempId: tempId,
            body: text,
            mine: true,
            sender_type: 'vendor',
            time: clockNow(),
            created_at_label: todayLabel(),
            seen: false
        });

        $.ajax({
            url: this.threadUrl(this.cfg.sendUrl),
            method: 'POST',
            data: { body: text },
            headers: this.headers(),
            dataType: 'json'
        }).done(function (res) {
            var $temp = self.$body.find('.ec-msg[data-temp="' + tempId + '"]');
            if ($temp.length) {
                $temp.remove();
            }

            var msg = res && res.message;
            var id = msg ? (parseInt(msg.id, 10) || 0) : 0;
            if (msg && id && !self.rendered[id]) {
                self.appendMessage(msg);
            }

            self.$input.val('').trigger('input');
            self.rememberSent(text);
            self.scrollToBottom(true);
        }).fail(function (xhr) {
            var $temp = self.$body.find('.ec-msg[data-temp="' + tempId + '"]');
            if ($temp.length) {
                $temp.remove();
            }
            self.showError(self.errorText(xhr));
        }).always(function () {
            self.sending = false;
            self.$send.prop('disabled', false).removeAttr('aria-busy').html(sendHtml);
            if (self.$body.find('.ec-msg').length) {
                self.$emptyThread.addClass('d-none');
            }
            self.$input.focus();
        });
    };

    Chat.prototype.errorText = function (xhr) {
        var json = xhr && xhr.responseJSON;
        if (json && json.errors && json.errors.body && json.errors.body[0]) {
            return json.errors.body[0];
        }
        if (json && json.message) {
            return json.message;
        }
        return this.cfg.msgError || FALLBACK_ERROR;
    };

    Chat.prototype.showError = function (text) {
        this.$error.text(String(text || '')).removeClass('d-none');
    };

    Chat.prototype.hideError = function () {
        this.$error.addClass('d-none').text('');
    };

    /** Keep the sidebar preview/time in sync without waiting for the next poll. */
    Chat.prototype.rememberSent = function (text) {
        var $el = this.$list.children('.ec-conv[data-id="' + this.conversationId + '"]');
        if (!$el.length) {
            return;
        }

        $el.find('.ec-conv__preview').first().text(truncate(text, 46));
        $el.find('.ec-conv__time').first().text(clockNow());
        $el.find('.ec-conv__badge').remove();
        this.$list.prepend($el);
    };

    /* ── Sidebar ────────────────────────────────────────────────────── */

    Chat.prototype.fetchConversations = function () {
        var self = this;

        if (this.busyConversations || document.hidden || !this.cfg.conversationsUrl) {
            return;
        }

        this.busyConversations = true;

        var data = this.conversationId ? { active_id: this.conversationId } : {};

        $.ajax({
            url: this.cfg.conversationsUrl,
            method: 'GET',
            data: data,
            headers: this.headers(),
            dataType: 'json'
        }).done(function (res) {
            self.renderConversations(res || {});
        }).always(function () {
            self.busyConversations = false;
        });
    };

    Chat.prototype.renderConversations = function (res) {
        var self = this;
        var items = res.conversations || [];
        var present = {};

        if (!items.length) {
            this.$list.children('.ec-conv').remove();
            this.ensureListEmpty(true);
            this.paintUnreadTotal(res.unread_total || 0);
            return;
        }

        this.ensureListEmpty(false);

        items.forEach(function (c) {
            var id = parseInt(c.id, 10) || 0;
            present[id] = true;

            var $el = self.$list.children('.ec-conv[data-id="' + id + '"]');
            if (!$el.length) {
                $el = self.buildConversation(c);
            }

            $el.find('.ec-conv__name').first().text(String(c.counterpart_name || 'Customer'));
            $el.find('.ec-conv__preview').first().text(String(c.last_message || ''));
            $el.find('.ec-conv__time').first().text(String(c.last_message_time || ''));

            var $badge = $el.find('.ec-conv__badge');
            var unread = parseInt(c.unread_count, 10) || 0;

            if (unread > 0) {
                if ($badge.length) {
                    $badge.text(unread);
                } else {
                    $('<span class="ec-conv__badge"></span>')
                        .text(unread)
                        .appendTo($el.find('.ec-conv__row').last());
                }
            } else {
                $badge.remove();
            }

            // Server order is activity-desc — re-append so new activity bubbles up.
            self.$list.append($el);
        });

        this.$list.children('.ec-conv').each(function () {
            var id = parseInt($(this).attr('data-id'), 10) || 0;
            if (!present[id]) {
                $(this).remove();
            }
        });

        this.paintUnreadTotal(res.unread_total || 0);
    };

    /** Build a conversation row entirely from text nodes (no HTML strings). */
    Chat.prototype.buildConversation = function (c) {
        var id = parseInt(c.id, 10) || 0;
        var name = String(c.counterpart_name || 'Customer');

        var $el = $('<a class="ec-conv"></a>')
            .attr('href', String(c.route || ('/messages/' + id)))
            .attr('data-id', id)
            .attr('data-name', name);

        var $avatar = $('<span class="ec-conv__avatar"></span>');
        if (c.counterpart_photo) {
            $('<img alt="">').attr('src', String(c.counterpart_photo)).appendTo($avatar);
        } else {
            $('<span class="ec-conv__initial"></span>')
                .text(name.charAt(0).toUpperCase())
                .appendTo($avatar);
        }
        $avatar.appendTo($el);

        var $main = $('<span class="ec-conv__main"></span>').appendTo($el);
        var $top = $('<span class="ec-conv__row"></span>').appendTo($main);
        $('<span class="ec-conv__name"></span>').text(name).appendTo($top);
        $('<span class="ec-conv__time"></span>').text(String(c.last_message_time || '')).appendTo($top);

        var $bottom = $('<span class="ec-conv__row"></span>').appendTo($main);
        $('<span class="ec-conv__preview"></span>').text(String(c.last_message || '')).appendTo($bottom);

        var unread = parseInt(c.unread_count, 10) || 0;
        if (unread > 0) {
            $('<span class="ec-conv__badge"></span>').text(unread).appendTo($bottom);
        }

        if (id && this.conversationId === id) {
            $el.addClass('is-active');
        }

        return $el;
    };

    Chat.prototype.ensureListEmpty = function (show) {
        var $empty = this.$list.children('.ec-chat__empty--side');

        if (show && !$empty.length) {
            var $box = $('<div class="ec-chat__empty ec-chat__empty--side"></div>');
            $('<i class="mdi mdi-message-text-outline" aria-hidden="true"></i>').appendTo($box);
            $('<p class="mb-1"></p>').text(this.cfg.emptyList).appendTo($box);
            $('<span></span>').text(this.cfg.emptyListSub).appendTo($box);
            this.$list.append($box);
        } else if (!show && $empty.length) {
            $empty.remove();
        }
    };

    Chat.prototype.setBadge = function (conversationId, count) {
        var $el = this.$list.children('.ec-conv[data-id="' + conversationId + '"]');
        var $badge = $el.find('.ec-conv__badge');

        count = parseInt(count, 10) || 0;

        if (count > 0) {
            if ($badge.length) {
                $badge.text(count);
            } else {
                $('<span class="ec-conv__badge"></span>')
                    .text(count)
                    .appendTo($el.find('.ec-conv__row').last());
            }
        } else {
            $badge.remove();
        }
    };

    /** Page-head "N unread" pill follows the summed sidebar counts. */
    Chat.prototype.paintUnreadTotal = function (total) {
        var $head = this.$root.closest('.page-wrapper').find('.ec-page-head-actions').first();
        if (!$head.length) {
            return;
        }

        var $badge = $head.find('.badge').first();
        total = parseInt(total, 10) || 0;

        if (total > 0) {
            if ($badge.length) {
                $badge.text(total + ' ' + this.cfg.labelUnread).show();
            } else {
                $('<span class="badge badge-danger py-2 px-3"></span>')
                    .text(total + ' ' + this.cfg.labelUnread)
                    .appendTo($head);
            }
        } else if ($badge.length) {
            $badge.hide();
        }
    };

    /** Nudge the page-head pill (never below zero). */
    Chat.prototype.shiftUnreadTotal = function (delta) {
        var $badge = this.$root.closest('.page-wrapper')
            .find('.ec-page-head-actions .badge')
            .first();

        if (!$badge.length) {
            return;
        }

        var current = parseInt(String($badge.text()).replace(/[^0-9]/g, ''), 10) || 0;
        this.paintUnreadTotal(Math.max(0, current + delta));
    };

    /* ── Entry point ────────────────────────────────────────────────── */

    var VendorChat = {
        init: function ($root) {
            $root = $($root || '.ec-chat');
            if (!$root.length) {
                return null;
            }

            var instance = $root.first().data('vendorChat');
            if (instance) {
                return instance;
            }

            instance = new Chat($root.first());
            $root.first().data('vendorChat', instance);

            return instance;
        }
    };

    window.VendorChat = VendorChat;

    $(function () {
        if ($('.ec-chat').length) {
            VendorChat.init($('.ec-chat').first());
        }
    });
})(jQuery);
