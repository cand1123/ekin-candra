/* =========================================================
   DROPDOWN HALUS — pengganti popup bawaan browser untuk <select>.
   <select> asli tetap dipakai (nilai form, validasi, onchange,
   opsi yang diisi ulang lewat AJAX), hanya daftar pilihannya
   yang diganti panel kustom beranimasi.
   Berlaku otomatis untuk semua <select> tunggal di halaman.
   Lewati satu select dengan atribut data-native-select.
   ========================================================= */
(function () {
    'use strict';

    var panel = null;      // elemen panel yang sedang terbuka
    var current = null;    // <select> pemilik panel
    var activeIdx = -1;    // indeks opsi yang disorot
    var items = [];        // [{el, opt}]
    var typed = '', typedTimer = null;
    var uid = 0;

    function eligible(sel) {
        return sel && sel.tagName === 'SELECT' && !sel.multiple &&
            !(sel.size > 1) && !sel.hasAttribute('data-native-select');
    }

    function build(sel) {
        var p = document.createElement('div');
        p.className = 'dd-panel';
        p.setAttribute('role', 'listbox');
        if (!sel.id) sel.id = 'dd-sel-' + (++uid);
        p.id = sel.id + '-dd';
        sel.setAttribute('aria-controls', p.id);

        items = [];
        var list = document.createElement('div');
        list.className = 'dd-list';

        Array.prototype.forEach.call(sel.children, function (node) {
            if (node.tagName === 'OPTGROUP') {
                var g = document.createElement('div');
                g.className = 'dd-group';
                g.textContent = node.label;
                list.appendChild(g);
                Array.prototype.forEach.call(node.children, function (o) { addOpt(list, o, node.disabled); });
            } else if (node.tagName === 'OPTION') {
                addOpt(list, node, false);
            }
        });

        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'dd-empty';
            empty.textContent = 'Tidak ada pilihan';
            list.appendChild(empty);
        }
        p.appendChild(list);
        return p;
    }

    function addOpt(list, opt, groupDisabled) {
        if (opt.hidden) return;
        var el = document.createElement('div');
        el.className = 'dd-opt';
        el.id = 'dd-opt-' + (++uid);
        el.setAttribute('role', 'option');
        var isPlaceholder = opt.value === '';
        if (isPlaceholder) el.classList.add('is-placeholder');
        if (opt.disabled || groupDisabled) {
            el.classList.add('is-disabled');
            el.setAttribute('aria-disabled', 'true');
        }
        if (opt.selected && !isPlaceholder) {
            el.classList.add('is-selected');
            el.setAttribute('aria-selected', 'true');
        }
        var txt = document.createElement('span');
        txt.className = 'dd-opt__text';
        txt.textContent = opt.text;
        el.appendChild(txt);
        var check = document.createElement('i');
        check.className = 'bi bi-check2 dd-opt__check';
        check.setAttribute('aria-hidden', 'true');
        el.appendChild(check);

        var idx = items.length;
        el.addEventListener('mousemove', function () { if (activeIdx !== idx) setActive(idx, false); });
        el.addEventListener('mousedown', function (e) { e.preventDefault(); });
        el.addEventListener('click', function () { choose(idx); });
        items.push({ el: el, opt: opt, disabled: opt.disabled || groupDisabled });
        list.appendChild(el);
    }

    function position() {
        if (!panel || !current) return;
        var r = current.getBoundingClientRect();
        var vw = document.documentElement.clientWidth;
        var vh = window.innerHeight;
        var gap = 6, margin = 8;
        var width = Math.min(Math.max(r.width, 220), vw - margin * 2);
        var left = Math.min(Math.max(r.left, margin), vw - width - margin);

        panel.style.width = width + 'px';
        panel.style.left = left + 'px';
        panel.style.maxHeight = '';
        var natural = Math.min(panel.scrollHeight, 320);
        var below = vh - r.bottom - gap - margin;
        var above = r.top - gap - margin;
        var up = below < Math.min(natural, 200) && above > below;
        var avail = Math.max(120, up ? above : below);

        panel.style.maxHeight = Math.min(320, avail) + 'px';
        panel.classList.toggle('is-up', up);
        if (up) {
            panel.style.top = '';
            panel.style.bottom = (vh - r.top + gap) + 'px';
        } else {
            panel.style.bottom = '';
            panel.style.top = (r.bottom + gap) + 'px';
        }

        // Tutup bila select tergulir keluar layar.
        if (r.bottom < 0 || r.top > vh) close(false);
    }

    function setActive(i, scroll) {
        if (activeIdx >= 0 && items[activeIdx]) items[activeIdx].el.classList.remove('is-active');
        activeIdx = i;
        if (i < 0 || !items[i]) { current && current.removeAttribute('aria-activedescendant'); return; }
        items[i].el.classList.add('is-active');
        if (current) current.setAttribute('aria-activedescendant', items[i].el.id);
        if (scroll) {
            var list = panel.querySelector('.dd-list');
            var el = items[i].el;
            var top = el.offsetTop, bottom = top + el.offsetHeight;
            if (top < list.scrollTop) list.scrollTop = top - 4;
            else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight + 4;
        }
    }

    function move(step) {
        if (!items.length) return;
        var i = activeIdx;
        for (var n = 0; n < items.length; n++) {
            i = i + step;
            if (i < 0) i = items.length - 1;
            if (i >= items.length) i = 0;
            if (!items[i].disabled) { setActive(i, true); return; }
        }
    }

    function open(sel) {
        if (!eligible(sel) || sel.disabled) return;
        if (current === sel) { close(true); return; }
        close(false);
        current = sel;
        panel = build(sel);
        document.body.appendChild(panel);
        sel.classList.add('dd-open');
        sel.setAttribute('aria-expanded', 'true');

        var selIdx = -1;
        items.forEach(function (it, i) { if (it.opt.selected) selIdx = i; });
        position();
        setActive(selIdx >= 0 ? selIdx : -1, false);
        if (selIdx >= 0) {
            var list = panel.querySelector('.dd-list');
            var el = items[selIdx].el;
            list.scrollTop = el.offsetTop - (list.clientHeight - el.offsetHeight) / 2;
        }
        requestAnimationFrame(function () { panel && panel.classList.add('is-open'); });

        window.addEventListener('resize', position);
        window.addEventListener('scroll', onScroll, true);
    }

    function close(refocus) {
        if (!panel) return;
        var p = panel, sel = current;
        panel = null; current = null; items = []; activeIdx = -1;
        window.removeEventListener('resize', position);
        window.removeEventListener('scroll', onScroll, true);
        if (sel) {
            sel.classList.remove('dd-open');
            sel.setAttribute('aria-expanded', 'false');
            sel.removeAttribute('aria-activedescendant');
            if (refocus) { try { sel.focus({ preventScroll: true }); } catch (e) {} }
        }
        p.classList.remove('is-open');
        p.classList.add('is-closing');
        setTimeout(function () { p.remove(); }, 160);
    }

    function choose(i) {
        var it = items[i];
        if (!it || it.disabled || !current) return;
        var sel = current;
        var changed = !it.opt.selected;
        it.opt.selected = true;
        close(true);
        if (changed) {
            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function onScroll(e) {
        if (panel && e.target && panel.contains(e.target)) return;
        position();
    }

    function typeahead(ch) {
        typed += ch.toLowerCase();
        clearTimeout(typedTimer);
        typedTimer = setTimeout(function () { typed = ''; }, 600);
        for (var i = 0; i < items.length; i++) {
            if (!items[i].disabled && items[i].opt.text.trim().toLowerCase().indexOf(typed) === 0) {
                setActive(i, true); return;
            }
        }
    }

    /* ---------- Pemicu ---------- */

    // Mouse: cegah popup bawaan, buka panel sendiri.
    document.addEventListener('mousedown', function (e) {
        var sel = e.target && e.target.closest ? e.target.closest('select') : null;
        if (sel && eligible(sel)) {
            if (e.button !== 0) return;
            e.preventDefault();
            if (!sel.disabled) {
                try { sel.focus({ preventScroll: true }); } catch (err) {}
                open(sel);
            }
            return;
        }
        if (panel && !panel.contains(e.target)) close(false);
    }, true);

    // Sentuh: buka saat jari diangkat tanpa menggeser (bukan sedang scroll).
    var touchStart = null;
    document.addEventListener('touchstart', function (e) {
        var sel = e.target && e.target.closest ? e.target.closest('select') : null;
        touchStart = (sel && eligible(sel)) ? { sel: sel, x: e.touches[0].clientX, y: e.touches[0].clientY } : null;
        if (!sel && panel && !panel.contains(e.target)) close(false);
    }, { passive: true, capture: true });
    document.addEventListener('touchend', function (e) {
        if (!touchStart) return;
        var t = e.changedTouches[0];
        var sel = touchStart.sel;
        var moved = Math.abs(t.clientX - touchStart.x) > 10 || Math.abs(t.clientY - touchStart.y) > 10;
        touchStart = null;
        if (moved || !sel.contains(e.target)) return;
        e.preventDefault();
        if (!sel.disabled) {
            try { sel.focus({ preventScroll: true }); } catch (err) {}
            open(sel);
        }
    }, { passive: false, capture: true });

    // Keyboard pada <select> yang sedang fokus.
    document.addEventListener('keydown', function (e) {
        var sel = e.target;
        if (!eligible(sel)) return;
        var k = e.key;

        if (!panel || current !== sel) {
            if (k === 'Enter' || k === ' ' || k === 'F4' || k === 'ArrowDown' || k === 'ArrowUp') {
                e.preventDefault();
                open(sel);
            }
            return;
        }

        if (k === 'ArrowDown') { e.preventDefault(); move(1); }
        else if (k === 'ArrowUp') { e.preventDefault(); move(-1); }
        else if (k === 'Home') { e.preventDefault(); setActive(-1); move(1); }
        else if (k === 'End') { e.preventDefault(); setActive(items.length); move(-1); }
        else if (k === 'Enter' || k === ' ') {
            e.preventDefault();
            if (k === ' ' && typed) { typeahead(' '); return; }
            if (activeIdx >= 0) choose(activeIdx); else close(true);
        }
        else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
        else if (k === 'Tab') { close(false); }
        else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) { e.preventDefault(); typeahead(k); }
    }, true);

    document.addEventListener('focusout', function (e) {
        if (current && e.target === current) {
            setTimeout(function () {
                if (current && document.activeElement !== current) close(false);
            }, 0);
        }
    });

    // Opsi berubah saat panel terbuka (mis. AJAX) atau select jadi disabled: tutup.
    new MutationObserver(function () {
        if (current && (current.disabled || !document.body.contains(current))) close(false);
    }).observe(document.documentElement, { subtree: true, attributes: true, attributeFilter: ['disabled'], childList: true });

    window.__dropdownClose = function () { close(false); };
})();
