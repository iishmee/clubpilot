/*
 * ClubPilot UI behaviour. Plain script, no build step.
 *
 * 1. Submit guard: once a POST form is submitted, its buttons show a spinner
 *    and further submits are ignored, so side-effecting actions (approve,
 *    reject, register, check in…) cannot be double-submitted. Buttons are NOT
 *    given the `disabled` attribute, because a disabled submitter is left out
 *    of the request and some forms rely on the clicked button's name/value.
 * 2. Optional confirmation: <form data-confirm="Question?"> asks first.
 * 3. Toasts: flash toasts dismiss themselves after a few seconds (paused while
 *    hovered or focused) and can be closed by hand.
 */
(function () {
    'use strict';

    var sidebar = document.getElementById('cp-sidebar');
    var navigationToggle = document.querySelector('.cp-navigation-toggle');
    if (sidebar && navigationToggle) {
        var desktopNavigation = window.matchMedia('(min-width: 992px)');

        function updateNavigationToggle() {
            navigationToggle.setAttribute('aria-expanded', desktopNavigation.matches
                ? String(!document.body.classList.contains('cp-sidebar-compact'))
                : String(sidebar.classList.contains('show')));
        }

        navigationToggle.addEventListener('click', function (event) {
            if (!desktopNavigation.matches) {
                window.bootstrap.Offcanvas.getOrCreateInstance(sidebar).toggle(navigationToggle);
                return;
            }
            document.body.classList.toggle('cp-sidebar-compact');
            updateNavigationToggle();
        });

        sidebar.querySelectorAll('.cp-nav-group').forEach(function (group) {
            group.querySelector('summary').addEventListener('click', function () {
                if (desktopNavigation.matches && document.body.classList.contains('cp-sidebar-compact')) {
                    document.body.classList.remove('cp-sidebar-compact');
                    group.open = false;
                    updateNavigationToggle();
                }
                if (!group.open) {
                    sidebar.querySelectorAll('.cp-nav-group[open]').forEach(function (otherGroup) {
                        if (otherGroup !== group) otherGroup.open = false;
                    });
                }
            });
        });

        sidebar.addEventListener('shown.bs.offcanvas', updateNavigationToggle);
        sidebar.addEventListener('hidden.bs.offcanvas', function () {
            updateNavigationToggle();
            navigationToggle.focus();
        });
        desktopNavigation.addEventListener('change', function () {
            if (desktopNavigation.matches && window.bootstrap) {
                var drawer = window.bootstrap.Offcanvas.getInstance(sidebar);
                if (drawer) drawer.hide();
            }
            updateNavigationToggle();
        });
        updateNavigationToggle();
    }

    function addSpinner(button) {
        if (button.querySelector('.cp-spinner')) return;
        var spinner = document.createElement('span');
        spinner.className = 'cp-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button.prepend(spinner);
    }

    function submitButtons(form) {
        return Array.prototype.slice.call(
            form.querySelectorAll('button:not([type="button"]):not([type="reset"]), input[type="submit"]')
        );
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        var question = form.getAttribute('data-confirm');
        if (question && !window.confirm(question)) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        var submitter = event.submitter || submitButtons(form)[0];
        submitButtons(form).forEach(function (button) {
            button.setAttribute('aria-disabled', 'true');
            button.classList.add('is-loading');
            if (button === submitter && button.tagName === 'BUTTON') addSpinner(button);
        });
    });

    // Returning with the back button can restore a page from the bfcache with
    // its forms still marked as submitting; reset them.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            submitButtons(form).forEach(function (button) {
                button.removeAttribute('aria-disabled');
                button.classList.remove('is-loading');
            });
        });
    });

    function dismiss(toast) {
        if (toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.setTimeout(function () { toast.remove(); }, reduce ? 0 : 190);
    }

    document.querySelectorAll('.cp-toast').forEach(function (toast) {
        var remaining = 6000;
        var started = Date.now();
        var timer = window.setTimeout(function () { dismiss(toast); }, remaining);

        var paused = false;

        function pause() {
            if (paused) return;
            paused = true;
            window.clearTimeout(timer);
            remaining -= Date.now() - started;
        }

        function resume() {
            if (!paused || toast.matches(':hover') || toast.contains(document.activeElement)) return;
            paused = false;
            started = Date.now();
            timer = window.setTimeout(function () { dismiss(toast); }, Math.max(remaining, 1500));
        }

        toast.addEventListener('mouseenter', pause);
        toast.addEventListener('mouseleave', resume);
        toast.addEventListener('focusin', pause);
        toast.addEventListener('focusout', resume);

        var close = toast.querySelector('.cp-toast-close');
        if (close) close.addEventListener('click', function () { dismiss(toast); });
    });
})();
