/**
 * Rsvpkit client behaviour.
 *
 * Every form here also works without JavaScript (it posts to a PHP route that
 * redirects), so this file only upgrades the interaction: inline validation,
 * busy states, in-place updates and confirmations.
 */
(function () {
    'use strict';

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

    var announcer = document.querySelector('[data-live-status]');
    if (!announcer) {
        announcer = document.createElement('p');
        announcer.className = 'sr-only';
        announcer.setAttribute('aria-live', 'polite');
        document.body.appendChild(announcer);
    }

    function announce(message) {
        announcer.textContent = '';
        window.setTimeout(function () {
            announcer.textContent = message;
        }, 40);
    }

    function request(url, method, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: body === undefined ? undefined : JSON.stringify(body)
        }).then(function (response) {
            return response.json().catch(function () {
                return null;
            }).then(function (payload) {
                // A dead session on an organizer call goes back to the login page
                // with the current route preserved. Login failures never redirect.
                if (response.status === 401 && url !== '/api/login') {
                    window.location.assign('/login?next=' + encodeURIComponent(window.location.pathname));
                }

                return { ok: response.ok, status: response.status, payload: payload };
            });
        }).catch(function () {
            return { ok: false, status: 0, payload: null };
        });
    }

    function setBusy(button, busy, busyLabel) {
        if (!button) {
            return;
        }
        var label = button.querySelector('.btn-label');
        if (busy) {
            if (label) {
                button.dataset.idleLabel = label.textContent;
                label.textContent = busyLabel || 'Working…';
            }
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        } else {
            if (label && button.dataset.idleLabel) {
                label.textContent = button.dataset.idleLabel;
            }
            delete button.dataset.idleLabel;
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    }

    function clearField(input) {
        if (!input) {
            return;
        }
        var field = input.closest('.field');
        if (!field) {
            return;
        }
        var error = field.querySelector('.field-error');
        if (error) {
            error.textContent = '';
            error.hidden = true;
        }
        field.classList.remove('has-error');
        input.removeAttribute('aria-invalid');
    }

    function showField(input, message) {
        if (!input) {
            return;
        }
        var field = input.closest('.field');
        if (!field) {
            return;
        }
        var error = field.querySelector('.field-error');
        if (error) {
            error.textContent = message;
            error.hidden = false;
        }
        field.classList.add('has-error');
        input.setAttribute('aria-invalid', 'true');
    }

    function showFormError(element, message) {
        if (!element) {
            return;
        }
        element.textContent = message || '';
        element.hidden = !message;
    }

    function showRowError(element, message) {
        if (!element) {
            return;
        }
        element.textContent = message || '';
        element.hidden = !message;
    }

    function applyFieldErrors(fields, inputs) {
        if (!fields) {
            return null;
        }
        var firstInvalid = null;
        Object.keys(fields).forEach(function (key) {
            var input = inputs[key];
            if (input) {
                showField(input, String(fields[key]));
                if (!firstInvalid) {
                    firstInvalid = input;
                }
            }
        });
        return firstInvalid;
    }

    function updateCounters(counts) {
        if (!counts) {
            return;
        }
        document.querySelectorAll('[data-count]').forEach(function (node) {
            var key = node.dataset.count;
            if (counts[key] !== undefined) {
                node.textContent = counts[key];
            }
        });
        document.querySelectorAll('[data-tab-count]').forEach(function (node) {
            var key = node.dataset.tabCount;
            var value = key === 'all' ? counts.total : counts[key];
            if (value !== undefined) {
                node.textContent = value;
            }
        });
        document.querySelectorAll('[data-checked-count]').forEach(function (node) {
            if (counts.checked_in !== undefined) {
                node.textContent = counts.checked_in;
            }
        });
        document.querySelectorAll('[data-confirmed-count]').forEach(function (node) {
            if (counts.yes !== undefined) {
                node.textContent = counts.yes;
            }
        });
    }

    /* ---------------------------------------------------------------- login */
    var loginForm = document.getElementById('login-form');
    if (loginForm) {
        var emailInput = document.getElementById('email');
        var passwordInput = document.getElementById('password');
        var loginError = document.getElementById('login-error');
        var loginSubmit = document.getElementById('login-submit');
        var nextInput = loginForm.querySelector('[name="next"]');

        loginForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (loginSubmit && loginSubmit.disabled) {
                return;
            }

            var email = emailInput ? emailInput.value.trim() : '';
            var password = passwordInput ? passwordInput.value : '';
            clearField(emailInput);
            clearField(passwordInput);
            showFormError(loginError, '');

            var valid = true;
            if (email === '') {
                showField(emailInput, 'Enter your email or username.');
                valid = false;
            }
            if (password === '') {
                showField(passwordInput, 'Enter your password.');
                valid = false;
            }
            if (!valid) {
                if (email === '' && emailInput) {
                    emailInput.focus();
                } else if (passwordInput) {
                    passwordInput.focus();
                }
                return;
            }

            setBusy(loginSubmit, true, 'Signing in…');
            request('/api/login', 'POST', {
                email: email,
                password: password,
                next: nextInput ? nextInput.value : ''
            }).then(function (result) {
                if (result.ok && result.payload && result.payload.ok) {
                    var redirect = result.payload.data && result.payload.data.redirect;
                    window.location.assign(redirect || '/dashboard');
                    return;
                }
                setBusy(loginSubmit, false);
                var firstInvalid = applyFieldErrors(result.payload && result.payload.fields, {
                    email: emailInput,
                    password: passwordInput
                });
                showFormError(
                    loginError,
                    (result.payload && result.payload.error) || 'Could not sign in. Please try again.'
                );
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            });
        });

        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!passwordInput) {
                    return;
                }
                var reveal = passwordInput.type === 'password';
                passwordInput.type = reveal ? 'text' : 'password';
                button.textContent = reveal ? 'Hide' : 'Show';
                button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                passwordInput.focus();
            });
        });

        document.querySelectorAll('[data-fill-demo]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (emailInput) {
                    emailInput.value = 'cenius@cenius.ai';
                }
                if (passwordInput) {
                    passwordInput.value = 'cenius';
                }
                clearField(emailInput);
                clearField(passwordInput);
                showFormError(loginError, '');
                if (passwordInput) {
                    passwordInput.focus();
                }
                announce('Demo credentials filled in.');
            });
        });
    }

    /* --------------------------------------------------------- event create */
    var eventForm = document.getElementById('event-form');
    if (eventForm) {
        var eventSubmit = document.getElementById('event-submit');
        var eventFormError = document.getElementById('event-form-error');
        var eventInputs = {
            title: document.getElementById('title'),
            venue: document.getElementById('venue'),
            event_date: document.getElementById('event_date'),
            capacity: document.getElementById('capacity'),
            description: document.getElementById('description')
        };

        eventForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (eventForm.dataset.submitting === '1') {
                return;
            }

            Object.keys(eventInputs).forEach(function (key) {
                clearField(eventInputs[key]);
            });
            showFormError(eventFormError, '');

            var values = {
                title: eventInputs.title ? eventInputs.title.value.trim() : '',
                venue: eventInputs.venue ? eventInputs.venue.value.trim() : '',
                event_date: eventInputs.event_date ? eventInputs.event_date.value : '',
                capacity: eventInputs.capacity ? eventInputs.capacity.value.trim() : '',
                description: eventInputs.description ? eventInputs.description.value.trim() : ''
            };

            var firstInvalid = null;
            if (values.title.length < 2) {
                showField(eventInputs.title, values.title === '' ? 'Event title is required.' : 'Event title must be at least 2 characters.');
                firstInvalid = firstInvalid || eventInputs.title;
            }
            if (values.venue.length < 2) {
                showField(eventInputs.venue, values.venue === '' ? 'Venue is required.' : 'Venue must be at least 2 characters.');
                firstInvalid = firstInvalid || eventInputs.venue;
            }
            if (values.event_date === '') {
                showField(eventInputs.event_date, 'Event date and time is required.');
                firstInvalid = firstInvalid || eventInputs.event_date;
            }
            var capacityNumber = Number(values.capacity);
            if (!/^\d+$/.test(values.capacity) || capacityNumber < 1 || capacityNumber > 100000) {
                showField(eventInputs.capacity, 'Capacity must be a whole number between 1 and 100000.');
                firstInvalid = firstInvalid || eventInputs.capacity;
            }
            if (firstInvalid) {
                firstInvalid.focus();
                return;
            }

            var method = eventForm.dataset.mode === 'edit' ? 'PUT' : 'POST';
            eventForm.dataset.submitting = '1';
            setBusy(eventSubmit, true, 'Saving…');

            request(eventForm.dataset.endpoint, method, values).then(function (result) {
                if (result.ok && result.payload && result.payload.ok) {
                    var redirect = result.payload.data && result.payload.data.redirect;
                    window.location.assign(redirect || '/dashboard');
                    return;
                }
                eventForm.dataset.submitting = '';
                setBusy(eventSubmit, false);
                var invalid = applyFieldErrors(result.payload && result.payload.fields, eventInputs);
                showFormError(
                    eventFormError,
                    (result.payload && result.payload.error) || 'Could not save this event. Please try again.'
                );
                if (invalid) {
                    invalid.focus();
                }
            });
        });
    }

    /* ------------------------------------------------------- confirm delete */
    var confirmDialog = document.getElementById('confirm-dialog');
    document.querySelectorAll('[data-confirm-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') {
                return;
            }
            var title = form.dataset.confirmTitle || 'Are you sure?';
            var body = form.dataset.confirmBody || 'This action cannot be undone.';
            var acceptLabel = form.dataset.confirmAccept || 'Confirm';

            function submitNow() {
                form.dataset.confirmed = '1';
                HTMLFormElement.prototype.submit.call(form);
            }

            if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
                if (window.confirm(title + '\n\n' + body)) {
                    submitNow();
                }
                event.preventDefault();
                return;
            }

            event.preventDefault();
            var titleNode = confirmDialog.querySelector('#confirm-title');
            var bodyNode = confirmDialog.querySelector('#confirm-body');
            var acceptNode = confirmDialog.querySelector('#confirm-accept');
            if (titleNode) {
                titleNode.textContent = title;
            }
            if (bodyNode) {
                bodyNode.textContent = body;
            }
            if (acceptNode) {
                acceptNode.textContent = acceptLabel;
            }

            var onClose = function () {
                confirmDialog.removeEventListener('close', onClose);
                if (confirmDialog.returnValue === 'confirm') {
                    submitNow();
                }
            };
            confirmDialog.addEventListener('close', onClose);
            confirmDialog.returnValue = '';
            confirmDialog.showModal();
        });
    });

    /* ------------------------------------------------- status (guest list) */
    var activeTab = document.querySelector('.tabs .tab.is-active');
    var activeFilter = 'all';
    if (activeTab) {
        var href = activeTab.getAttribute('href') || '';
        var match = href.match(/[?&]status=([a-z]+)/);
        if (match) {
            activeFilter = match[1];
        }
    }

    document.querySelectorAll('[data-status-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var status = event.submitter && event.submitter.value;
            if (!status) {
                return;
            }
            event.preventDefault();
            if (form.dataset.pending === '1') {
                return;
            }

            var row = form.closest('tr');
            var errorNode = form.querySelector('.row-error');
            var buttons = form.querySelectorAll('.seg-btn');
            showRowError(errorNode, '');
            form.dataset.pending = '1';
            buttons.forEach(function (button) {
                button.disabled = true;
            });

            request(form.dataset.patchUrl, 'PATCH', { status: status }).then(function (result) {
                form.dataset.pending = '';
                buttons.forEach(function (button) {
                    button.disabled = false;
                });

                if (!result.ok || !result.payload || !result.payload.ok) {
                    showRowError(
                        errorNode,
                        (result.payload && result.payload.error) || 'Could not update this response.'
                    );
                    announce((result.payload && result.payload.error) || 'Could not update this response.');
                    return;
                }

                var data = result.payload.data;
                var attendee = data.attendee;
                buttons.forEach(function (button) {
                    var isActive = button.value === attendee.status;
                    button.classList.toggle('is-active', isActive);
                    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
                updateCounters(data.counts);

                var meta = form.querySelector('.row-meta');
                if (attendee.status === 'waitlist') {
                    if (!meta) {
                        meta = document.createElement('p');
                        meta.className = 'row-meta mono';
                        form.appendChild(meta);
                    }
                    meta.textContent = attendee.waitlist_position ? 'Waitlist #' + attendee.waitlist_position : 'Waitlist';
                } else if (meta) {
                    meta.remove();
                }

                if (data.promoted) {
                    announce(data.promoted.name + ' was promoted from the waitlist to confirmed.');
                    var alert = document.createElement('div');
                    alert.className = 'alert alert-info';
                    alert.setAttribute('role', 'status');
                    var mark = document.createElement('span');
                    mark.className = 'alert-mark';
                    mark.setAttribute('aria-hidden', 'true');
                    mark.textContent = '›';
                    var text = document.createElement('p');
                    text.textContent = 'A spot opened up: ' + data.promoted.name + ' was promoted from the waitlist to confirmed.';
                    alert.appendChild(mark);
                    alert.appendChild(text);
                    var main = document.getElementById('main');
                    if (main) {
                        main.insertBefore(alert, main.firstChild);
                    }
                } else {
                    announce(data.message || 'Response updated.');
                }

                if (row && activeFilter !== 'all' && attendee.status !== activeFilter) {
                    row.remove();
                    var shown = document.querySelector('[data-shown-count]');
                    if (shown) {
                        var remaining = document.querySelectorAll('tr[data-guest-row]').length;
                        shown.textContent = remaining + ' shown';
                    }
                }
            });
        });
    });

    /* ------------------------------------------------------ door check-in */
    document.querySelectorAll('[data-checkin-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (form.dataset.pending === '1') {
                return;
            }

            var row = form.closest('.door-row');
            var errorNode = row ? row.querySelector('.row-error') : null;
            var button = form.querySelector('.btn-check');
            var label = button ? button.querySelector('.btn-label') : null;
            var hidden = form.querySelector('[name="checked_in"]');
            var currentlyChecked = form.dataset.checked === '1';

            showRowError(errorNode, '');
            form.dataset.pending = '1';
            if (button) {
                button.disabled = true;
            }

            request(form.dataset.patchUrl, 'PATCH', { checked_in: !currentlyChecked }).then(function (result) {
                form.dataset.pending = '';
                if (button) {
                    button.disabled = false;
                }

                if (!result.ok || !result.payload || !result.payload.ok) {
                    showRowError(
                        errorNode,
                        (result.payload && result.payload.error) || 'Could not update check-in.'
                    );
                    return;
                }

                var attendee = result.payload.data.attendee;
                var isChecked = Boolean(attendee.checked_in);
                form.dataset.checked = isChecked ? '1' : '0';
                if (hidden) {
                    hidden.value = isChecked ? '0' : '1';
                }
                if (button) {
                    button.classList.toggle('is-checked', isChecked);
                    button.setAttribute('aria-pressed', isChecked ? 'true' : 'false');
                }
                if (label) {
                    label.textContent = isChecked ? 'Checked in' : 'Check in';
                }
                if (row) {
                    row.classList.toggle('is-checked', isChecked);
                    var time = row.querySelector('[data-checked-time]');
                    if (time) {
                        var at = attendee.checked_in_at ? attendee.checked_in_at.slice(11, 16) : '';
                        time.textContent = isChecked && at ? 'in at ' + at : 'not arrived';
                    }
                }
                updateCounters(result.payload.data.counts);
                announce(attendee.name + (isChecked ? ' checked in.' : ' check-in cleared.'));
            });
        });
    });

    /* ------------------------------------------------- door search filter */
    var guestSearch = document.querySelector('[data-guest-search]');
    if (guestSearch) {
        var guestRows = Array.prototype.slice.call(document.querySelectorAll('[data-guest-row][data-search]'));
        var searchCount = document.querySelector('[data-search-count]');
        var searchEmpty = document.querySelector('[data-search-empty]');
        var searchEmptyText = document.querySelector('[data-search-empty-text]');

        var applySearch = function () {
            var query = guestSearch.value.trim().toLowerCase();
            var total = guestRows.length;
            var visible = 0;

            guestRows.forEach(function (row) {
                if (!row.isConnected) {
                    return;
                }
                var matches = query === '' || (row.dataset.search || '').indexOf(query) !== -1;
                row.hidden = !matches;
                if (matches) {
                    visible += 1;
                }
            });

            if (searchCount) {
                searchCount.textContent = query === ''
                    ? total + ' confirmed guest' + (total === 1 ? '' : 's') + ' on the door list'
                    : visible + ' of ' + total + ' confirmed guest' + (total === 1 ? '' : 's') + ' match “' + query + '”';
            }
            if (searchEmpty) {
                searchEmpty.hidden = !(query !== '' && visible === 0);
            }
            if (searchEmptyText && query !== '') {
                searchEmptyText.textContent = 'No confirmed guest matches “' + query + '”.';
            }
        };

        guestSearch.addEventListener('input', applySearch);
        document.querySelectorAll('[data-clear-search]').forEach(function (button) {
            button.addEventListener('click', function () {
                guestSearch.value = '';
                applySearch();
                guestSearch.focus();
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== '/') {
                return;
            }
            var tag = document.activeElement ? document.activeElement.tagName : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
                return;
            }
            event.preventDefault();
            guestSearch.focus();
        });
    }

    /* ---------------------------------------------------------- public RSVP */
    var rsvpForm = document.getElementById('rsvp-form');
    if (rsvpForm) {
        var rsvpSubmit = document.getElementById('rsvp-submit');
        var rsvpError = document.getElementById('rsvp-error');
        var nameInput = document.getElementById('name');
        var rsvpEmail = document.getElementById('email');
        var responseError = document.getElementById('response-error');

        rsvpForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (rsvpSubmit && rsvpSubmit.disabled) {
                return;
            }

            var name = nameInput ? nameInput.value.trim() : '';
            var email = rsvpEmail ? rsvpEmail.value.trim() : '';
            var checked = rsvpForm.querySelector('input[name="response"]:checked');
            var response = checked ? checked.value : '';

            clearField(nameInput);
            clearField(rsvpEmail);
            if (responseError) {
                responseError.textContent = '';
                responseError.hidden = true;
            }
            showFormError(rsvpError, '');

            var valid = true;
            if (name.length < 2) {
                showField(nameInput, name === '' ? 'Your name is required.' : 'Your name must be at least 2 characters.');
                valid = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showField(rsvpEmail, email === '' ? 'Email address is required.' : 'Enter a valid email address, like guest@example.com.');
                valid = false;
            }
            if (response === '') {
                if (responseError) {
                    responseError.textContent = 'Choose yes, no, or maybe.';
                    responseError.hidden = false;
                }
                valid = false;
            }
            if (!valid) {
                if (name.length < 2 && nameInput) {
                    nameInput.focus();
                } else if (rsvpEmail) {
                    rsvpEmail.focus();
                }
                return;
            }

            setBusy(rsvpSubmit, true, 'Sending…');
            var slug = rsvpForm.dataset.slug || '';
            request('/api/public/events/' + encodeURIComponent(slug) + '/rsvp', 'POST', {
                name: name,
                email: email,
                response: response
            }).then(function (result) {
                if (result.ok && result.payload && result.payload.ok) {
                    var redirect = result.payload.data && result.payload.data.redirect;
                    window.location.assign(redirect || '/e/' + encodeURIComponent(slug) + '?r=1');
                    return;
                }
                setBusy(rsvpSubmit, false);
                var fields = (result.payload && result.payload.fields) || {};
                var firstInvalid = applyFieldErrors(fields, { name: nameInput, email: rsvpEmail });
                if (fields.response && responseError) {
                    responseError.textContent = String(fields.response);
                    responseError.hidden = false;
                }
                showFormError(
                    rsvpError,
                    (result.payload && result.payload.error) || 'Could not save your RSVP. Please try again.'
                );
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            });
        });
    }

    /* --------------------------------------------------------------- copy */
    document.querySelectorAll('[data-copy-target]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.copyTarget);
            if (!input) {
                return;
            }
            var value = input.value;
            var label = button.querySelector('.btn-label');
            var original = label ? label.textContent : '';

            var done = function (copied) {
                if (label) {
                    label.textContent = copied ? 'Copied' : 'Press Ctrl+C';
                    window.setTimeout(function () {
                        label.textContent = original;
                    }, 1800);
                }
                announce(copied ? 'Public RSVP link copied to the clipboard.' : 'Select the link and copy it manually.');
                if (!copied) {
                    input.select();
                }
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(function () {
                    done(true);
                }).catch(function () {
                    var copied = false;
                    try {
                        input.select();
                        copied = document.execCommand('copy');
                    } catch (error) {
                        copied = false;
                    }
                    done(copied);
                });
                return;
            }

            var copied = false;
            try {
                input.select();
                copied = document.execCommand('copy');
            } catch (error) {
                copied = false;
            }
            done(copied);
        });
    });
})();
