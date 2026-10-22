(function () {
    'use strict';
    var config = window.AlhwaoSidebar;
    if (!config) return;
    var originals = new WeakMap();
    var boundLinks = new WeakSet();
    var originalsById = Object.create(null);
    var states = Object.create(null);
    var parentLinks = new WeakMap();
    var initialSelection = new WeakMap();
    var initialParents = new WeakMap();
    var observer;
    var layoutQueued = false;
    function refreshLayout() {
        if (layoutQueued) return;
        layoutQueued = true;
        window.requestAnimationFrame(function () {
            layoutQueued = false;
            // Core caches the menu height for sticky navigation. Refresh after our DOM changes,
            // using its existing event rather than overriding scrolling or native positioning.
            if (window.jQuery) window.jQuery(document).trigger('wp-pin-menu');
        });
    }
    function route(raw) {
        try {
            var url = new URL(raw.replace(/&amp;/g, '&'), window.location.href);
            url.hash = '';
            url.searchParams.sort();
            return url.href;
        } catch (ignored) { return ''; }
    }
    function matchesCurrent(href) {
        var current = new URL(window.location.href);
        var target = new URL(href);
        var sameAppPath = target.searchParams.get('page') !== 'wc-admin' || current.searchParams.get('path') === target.searchParams.get('path');
        return sameAppPath && current.origin === target.origin && current.pathname === target.pathname && Array.from(target.searchParams).every(function (pair) { return current.searchParams.get(pair[0]) === pair[1]; });
    }
    function promote(menu) {
        var moved = Object.create(null);
        (config.submenus || []).forEach(function (child) {
            var parent = document.getElementById(child.parentId);
            if (!parent || parent.parentElement !== menu) return;
            if (!initialParents.has(parent)) initialParents.set(parent, { url: window.location.href, current: parent.classList.contains('wp-has-current-submenu') });
            var list = parent.querySelector('ul.wp-submenu');
            if (!list) return;
            var expected = route(child.url);
            var source = Array.from(list.querySelectorAll('a[href]')).find(function (anchor) {
                return expected && route(anchor.href) === expected;
            });
            var item = document.getElementById(child.id);
            if (source) {
                var nativeItem = source.closest('li');
                if (!nativeItem || nativeItem.parentElement !== list) return;
                // A third-party menu refresh may recreate the native entry. Retain one real node.
                if (item && item !== nativeItem && item.classList.contains('alhwao-promoted')) item.remove();
                item = nativeItem;
                item.id = child.id;
                item.classList.add('menu-top', 'alhwao-promoted');
                source.classList.add('menu-top');
                var name = document.createElement('div');
                name.className = 'wp-menu-name';
                while (source.firstChild) name.appendChild(source.firstChild);
                var icon = document.createElement('div');
                icon.className = 'wp-menu-image dashicons-before dashicons-arrow-right-alt2';
                icon.setAttribute('aria-hidden', 'true');
                source.append(icon, name);
                if (child.group !== 'main') item.classList.add('alhwao-member', 'alhwao-group-' + child.group);
                var header = child.group === 'main' ? null : (config.groups || []).find(function (group) { return group.id === child.group; });
                var heading = header && document.getElementById(header.headerId);
                if (heading) {
                    var after = heading;
                    while (after.nextElementSibling && after.nextElementSibling.classList.contains('alhwao-group-' + child.group)) after = after.nextElementSibling;
                    after.after(item);
                } else menu.insertBefore(item, menu.querySelector('.alhwao-header, #collapse-menu'));
            }
            if (!item || item.parentElement !== menu) return;
            var anchor = item.querySelector('a.menu-top');
            if (!anchor) return;
            if (!initialSelection.has(item)) initialSelection.set(item, { url: window.location.href, current: item.classList.contains('current') });
            (moved[child.parentId] || (moved[child.parentId] = [])).push(anchor.href);
            // Preserve native edit-screen selection; resolve the wc-admin route after SPA updates too.
            var initial = initialSelection.get(item);
            var selected = matchesCurrent(anchor.href) || (initial.url === window.location.href && initial.current);
            item.classList.toggle('current', selected);
            if (selected) {
                anchor.setAttribute('aria-current', 'page');
            } else anchor.removeAttribute('aria-current');
            if (item.classList.contains('current')) {
                parent.classList.remove('wp-has-current-submenu', 'wp-menu-open');
                parent.classList.add('wp-not-current-submenu');
                var parentLink = parent.querySelector('a.menu-top');
                if (parentLink) {
                    parentLink.classList.remove('wp-has-current-submenu', 'wp-menu-open');
                    parentLink.classList.add('wp-not-current-submenu');
                    parentLink.removeAttribute('aria-current');
                }
            }
        });
        Object.keys(moved).forEach(function (id) {
            var parent = document.getElementById(id);
            var link = parent && parent.querySelector('a.menu-top');
            if (!link) return;
            if (!parentLinks.has(link)) parentLinks.set(link, link.getAttribute('href'));
            var original = parentLinks.get(link);
            var duplicate = moved[id].some(function (href) { return route(href) === route(original); });
            var remaining = parent.querySelector('ul.wp-submenu a[href]');
            parent.classList.toggle('alhwao-empty-parent', duplicate && !remaining);
            // Native parents often link to their first child; avoid a second link to the moved page.
            link.setAttribute('href', duplicate && remaining ? remaining.getAttribute('href') : original);
            var promotedCurrent = (config.submenus || []).some(function (child) {
                var node = document.getElementById(child.id);
                return child.parentId === id && node && node.classList.contains('current');
            });
            var nativeCurrent = Array.from(parent.querySelectorAll('ul.wp-submenu a[href]')).some(function (anchor) { return matchesCurrent(anchor.href); });
            var first = initialParents.get(parent);
            var active = !promotedCurrent && (nativeCurrent || (first && first.url === window.location.href && first.current));
            [parent, link].forEach(function (node) {
                node.classList.toggle('wp-has-current-submenu', active);
                node.classList.toggle('wp-not-current-submenu', !active);
                node.classList.toggle('wp-menu-open', active);
            });
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }
    function apply() {
        var menu = document.getElementById('adminmenu');
        if (!menu) return;
        if (observer) observer.disconnect();
        promote(menu);
        config.groups.forEach(function (group) {
            var header = document.getElementById(group.headerId);
            var link = header && header.querySelector('a.menu-top');
            if (!link) return;
            var items = Array.prototype.filter.call(menu.children, function (node) {
                return node.classList.contains('alhwao-group-' + group.id) || group.itemIds.indexOf(node.id) !== -1;
            });
            var storageKey = config.storageKey + (group.id === 'system' ? '' : ':' + group.id);
            if (!(group.id in states)) {
                var saved = null;
                try { saved = sessionStorage.getItem(storageKey); } catch (ignored) { /* Optional session storage. */ }
                states[group.id] = saved === '1';
            }
            function setOpen(open, persist) {
                states[group.id] = open;
                link.setAttribute('aria-expanded', String(open));
                header.classList.toggle('alhwao-open', open);
                items.forEach(function (node) {
                    if (!originals.has(node)) {
                        // A replacement node can inherit our collapsed inline style through cloneNode.
                        // Reuse the original known-node display state rather than preserving that hidden copy.
                        var initial = originalsById[node.id] || { value: node.style.getPropertyValue('display'), priority: node.style.getPropertyPriority('display') };
                        originals.set(node, initial);
                        if (node.id) originalsById[node.id] = initial;
                    }
                    var original = originals.get(node);
                    if (!open) node.style.setProperty('display', 'none', 'important');
                    else if (original.value) node.style.setProperty('display', original.value, original.priority);
                    else node.style.removeProperty('display');
                });
                if (persist) { try { sessionStorage.setItem(storageKey, open ? '1' : '0'); } catch (ignored) { /* Optional session storage. */ } }
                refreshLayout();
            }
            try {
                link.setAttribute('role', 'button');
                link.setAttribute('aria-controls', items.map(function (node) { return node.id; }).filter(Boolean).join(' '));
                // Replace callbacks when a plugin replaces nodes, retaining current item references.
                link.alhwaoToggle = function () { setOpen(!states[group.id], true); };
                link.alhwaoClose = function () { setOpen(false, true); };
                if (!boundLinks.has(link)) {
                    link.addEventListener('click', function (event) {
                        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                        event.preventDefault(); link.alhwaoToggle();
                    });
                    link.addEventListener('keydown', function (event) {
                        if (event.key === ' ' || event.key === 'Spacebar') { event.preventDefault(); link.alhwaoToggle(); }
                        if (event.key === 'Escape') { event.preventDefault(); link.alhwaoClose(); }
                    });
                    boundLinks.add(link);
                }
                setOpen(states[group.id], false);
            } catch (error) {
                items.forEach(function (node) {
                    var original = originals.get(node);
                    if (original && original.value) node.style.setProperty('display', original.value, original.priority);
                    else node.style.removeProperty('display');
                });
            }
        });
        if (observer) observer.observe(menu, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'href'] });
        refreshLayout();
    }
    function start() {
        if (window.MutationObserver) observer = new MutationObserver(apply);
        window.addEventListener('popstate', apply);
        if (window.navigation) window.navigation.addEventListener('currententrychange', apply);
        apply();
        // Also cover late wrapping, icons and third-party height changes without polling.
        var menu = document.getElementById('adminmenu');
        if (menu && window.ResizeObserver) new ResizeObserver(refreshLayout).observe(menu);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
}());
