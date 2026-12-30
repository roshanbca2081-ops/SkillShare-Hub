/* ui.js: popups, dropdowns, menus, tabs and alerts in plain JavaScript */
(function () {
    const store = new WeakMap();
    const fire = (el, name, extra) => {
        const e = new Event(name, { bubbles: true, cancelable: true });
        Object.assign(e, extra || {});
        el.dispatchEvent(e);
        return !e.defaultPrevented;
    };
    const find = (el) => document.querySelector(el.getAttribute('data-bs-target') || el.getAttribute('href'));

    class Base {
        constructor(el, options) { this.el = el; this.options = options || {}; store.set(el, this); }
        static getInstance(el) { const i = store.get(el); return i instanceof this ? i : null; }
        static getOrCreateInstance(el) { return this.getInstance(el) || new this(el); }
    }

    class Modal extends Base {
        show(trigger) {
            if (!fire(this.el, 'show.bs.modal', { relatedTarget: trigger })) return;
            this.el.classList.add('show');
            this.el.style.display = 'block';
            this.el.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');
            fire(this.el, 'shown.bs.modal', { relatedTarget: trigger });
        }
        hide() {
            if (!fire(this.el, 'hide.bs.modal')) return;
            this.el.classList.remove('show');
            this.el.style.display = 'none';
            this.el.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.modal.show')) document.body.classList.remove('modal-open');
            fire(this.el, 'hidden.bs.modal');
        }
        toggle() { this.el.classList.contains('show') ? this.hide() : this.show(); }
    }

    class Toast extends Base {
        show() {
            this.el.classList.add('show');
            if (this.options.autohide !== false) setTimeout(() => this.hide(), this.options.delay || 5000);
        }
        hide() { this.el.classList.remove('show'); fire(this.el, 'hidden.bs.toast'); }
    }

    // Tooltips and popovers use the browser's own title bubble
    class Tooltip extends Base {
        constructor(el, options) {
            super(el, options);
            const text = el.getAttribute('data-bs-title') || el.getAttribute('data-bs-content');
            if (text && !el.title) el.title = text;
        }
    }
    class Popover extends Tooltip {}

    const closeMenus = (except) => document.querySelectorAll('.dropdown-menu.show').forEach((m) => {
        if (m !== except) m.classList.remove('show');
    });

    document.addEventListener('click', (event) => {
        const drop = event.target.closest('[data-bs-toggle="dropdown"]');
        if (drop) {
            event.preventDefault();
            const menu = drop.parentElement.querySelector('.dropdown-menu');
            closeMenus(menu);
            if (menu) drop.setAttribute('aria-expanded', menu.classList.toggle('show'));
            return;
        }
        closeMenus(null);

        const toggle = event.target.closest('[data-bs-toggle]');
        if (toggle) {
            const type = toggle.getAttribute('data-bs-toggle');
            const target = ['modal', 'collapse', 'tab'].includes(type) ? find(toggle) : null;
            if (target) {
                event.preventDefault();
                if (type === 'modal') Modal.getOrCreateInstance(target).show(toggle);
                if (type === 'collapse') {
                    const open = target.classList.toggle('show');
                    toggle.setAttribute('aria-expanded', open);
                    toggle.classList.toggle('collapsed', !open);
                    fire(target, open ? 'shown.bs.collapse' : 'hidden.bs.collapse');
                }
                if (type === 'tab') {
                    const list = toggle.closest('.nav');
                    if (list) list.querySelectorAll('.nav-link').forEach((l) => l.classList.remove('active'));
                    toggle.classList.add('active');
                    Array.from(target.parentElement.children).forEach((p) => p.classList.remove('active', 'show'));
                    target.classList.add('active', 'show');
                    fire(toggle, 'shown.bs.tab');
                }
                return;
            }
        }

        const dismiss = event.target.closest('[data-bs-dismiss]');
        if (dismiss) {
            const type = dismiss.getAttribute('data-bs-dismiss');
            const box = dismiss.closest('.' + type);
            if (!box) return;
            if (type === 'modal') Modal.getOrCreateInstance(box).hide();
            else box.remove();
        } else if (event.target.classList.contains('modal')) {
            if (event.target.getAttribute('data-bs-backdrop') !== 'static') Modal.getOrCreateInstance(event.target).hide();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeMenus(null);
        const open = document.querySelector('.modal.show');
        if (open) Modal.getOrCreateInstance(open).hide();
    });

    // The older pages call these names, so they are kept
    window.bootstrap = { Modal, Toast, Tooltip, Popover };
})();
