/* ==========================================================================
   TaskMinder — Shared Interactive App UI Controller
   Handles collapsible sidebar, mobile drawer, profile menu, toasts & dialogs.
   ========================================================================== */

(function () {
  'use strict';

  const STORAGE_KEY = 'taskminder_sidebar_collapsed';

  /* ---------- Sidebar & Mobile Drawer ---------- */
  function initSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const backdrop = document.getElementById('sidebar-backdrop');

    if (!sidebar) return;

    // Restore collapsed state on desktop
    const saved = localStorage.getItem(STORAGE_KEY) === '1';
    if (saved && window.innerWidth > 960) {
      document.body.classList.add('sidebar-collapsed');
      if (collapseBtn) collapseBtn.setAttribute('aria-expanded', 'false');
    }

    if (collapseBtn) {
      collapseBtn.addEventListener('click', () => {
        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
        collapseBtn.setAttribute('aria-expanded', String(!isCollapsed));
        localStorage.setItem(STORAGE_KEY, isCollapsed ? '1' : '0');

        // Trigger resize so FullCalendar / charts recalculate cleanly
        window.setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
      });
    }

    function openMobileMenu() {
      sidebar.classList.add('is-mobile-open');
      if (backdrop) backdrop.classList.add('is-open');
      if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }

    function closeMobileMenu() {
      sidebar.classList.remove('is-mobile-open');
      if (backdrop) backdrop.classList.remove('is-open');
      if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    if (mobileBtn) {
      mobileBtn.addEventListener('click', () => {
        if (sidebar.classList.contains('is-mobile-open')) {
          closeMobileMenu();
        } else {
          openMobileMenu();
        }
      });
    }

    if (backdrop) {
      backdrop.addEventListener('click', closeMobileMenu);
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('is-mobile-open')) {
        closeMobileMenu();
      }
    });
  }

  /* ---------- Profile Dropdown ---------- */
  function initProfileMenu() {
    const menu = document.getElementById('profile-menu');
    const trigger = document.getElementById('profile-trigger');
    if (!menu || !trigger) return;

    function close() {
      menu.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !menu.classList.contains('is-open');
      menu.classList.toggle('is-open', willOpen);
      trigger.setAttribute('aria-expanded', String(willOpen));
    });

    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target)) close();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
    });
  }

  /* ---------- Toast Manager ---------- */
  function ensureToastStack() {
    let stack = document.getElementById('tm-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'tm-toast-stack';
      stack.className = 'tm-toast-stack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    return stack;
  }

  function showToast(message, type = 'success', title = '') {
    const stack = ensureToastStack();
    const icons = {
      success: 'ph ph-check-circle',
      error: 'ph ph-warning-circle',
      info: 'ph ph-info',
    };
    const defaultTitles = {
      success: 'Berhasil',
      error: 'Terjadi kesalahan',
      info: 'Informasi',
    };

    const toast = document.createElement('div');
    toast.className = 'tm-toast';
    toast.dataset.type = type;
    toast.setAttribute('role', 'status');

    toast.innerHTML = `
      <div class="tm-toast-icon"><i class="${icons[type] || icons.info}"></i></div>
      <div class="tm-toast-content">
        <div class="tm-toast-title">${escapeHtml(title || defaultTitles[type] || 'Notifikasi')}</div>
        <div class="tm-toast-msg">${escapeHtml(message)}</div>
      </div>
      <button type="button" class="tm-toast-close" aria-label="Tutup notifikasi">
        <i class="ph ph-x"></i>
      </button>
      <div class="tm-toast-bar"></div>
    `;

    const dismiss = () => {
      if (toast.classList.contains('is-leaving')) return;
      toast.classList.add('is-leaving');
      window.setTimeout(() => toast.remove(), 220);
    };

    toast.querySelector('.tm-toast-close').addEventListener('click', dismiss);
    stack.appendChild(toast);
    window.setTimeout(dismiss, 4000);
  }

  /* ---------- Native <dialog> Backdrop Light-Dismiss ---------- */
  function initDialogs() {
    document.querySelectorAll('dialog.tm-dialog').forEach((dlg) => {
      dlg.addEventListener('click', (e) => {
        if (e.target === dlg) {
          dlg.close();
        }
      });

      dlg.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => dlg.close());
      });
    });
  }

  /* ---------- Keyboard Shortcut: Ctrl+K or / focuses search ---------- */
  function initSearchShortcut() {
    const searchInput = document.querySelector('[data-quick-search]');
    if (!searchInput) return;

    document.addEventListener('keydown', (e) => {
      const tag = document.activeElement?.tagName;
      const isTyping = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';

      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        searchInput.focus();
        searchInput.select();
      } else if (e.key === '/' && !isTyping) {
        e.preventDefault();
        searchInput.focus();
      }
    });
  }

  /* ---------- Countdown Helper (Indonesian) ---------- */
  function getDeadlineMeta(dateStr) {
    if (!dateStr) {
      return { status: 'upcoming', label: 'Tanpa tenggat', daysDiff: 999, formattedDate: '-' };
    }
    const [y, m, d] = dateStr.split('-').map(Number);
    const target = new Date(y, m - 1, d);
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const daysDiff = Math.round((target - today) / 86400000);

    const formattedDate = new Intl.DateTimeFormat('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(target);

    if (daysDiff < 0) {
      return {
        status: 'overdue',
        label: `Terlewat ${Math.abs(daysDiff)} hari`,
        daysDiff,
        formattedDate,
      };
    }
    if (daysDiff === 0) {
      return { status: 'soon', label: 'Hari ini', daysDiff, formattedDate };
    }
    if (daysDiff === 1) {
      return { status: 'soon', label: 'Besok', daysDiff, formattedDate };
    }
    if (daysDiff <= 3) {
      return { status: 'soon', label: `${daysDiff} hari lagi`, daysDiff, formattedDate };
    }
    return { status: 'upcoming', label: `${daysDiff} hari lagi`, daysDiff, formattedDate };
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /* ---------- Anti Double-Submit Loading Lock ---------- */
  function initSubmitLock() {
    document.querySelectorAll('form[data-submit-lock]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          return;
        }
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
          return;
        }

        form.dataset.submitting = '1';
        const submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitter) {
          // Preserve button name/value before disabling so PHP isset($_POST['submit']) still works
          if (submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value || '1';
            form.appendChild(hidden);
          }

          submitter.disabled = true;
          submitter.classList.add('is-loading');
          submitter.setAttribute('aria-busy', 'true');
          if (submitter.tagName === 'BUTTON') {
            const loadingText = submitter.dataset.loadingText || 'Memproses...';
            submitter.innerHTML = `<span class="tm-btn-spinner" aria-hidden="true"></span><span>${escapeHtml(loadingText)}</span>`;
          }
        }
      });
    });

    // Reset lock if user navigates back via bfcache
    window.addEventListener('pageshow', (e) => {
      if (e.persisted) {
        document.querySelectorAll('form[data-submit-lock]').forEach((form) => {
          delete form.dataset.submitting;
        });
      }
    });
  }

  /* ---------- Boot ---------- */
  document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initProfileMenu();
    initDialogs();
    initSearchShortcut();
    initSubmitLock();

    // Auto-trigger server flash toast if present
    const flashEl = document.getElementById('tm-flash-data');
    if (flashEl) {
      const msg = flashEl.dataset.message;
      const type = flashEl.dataset.type || 'success';
      if (msg) showToast(msg, type);
    }
  });

  window.TaskMinderUI = {
    toast: showToast,
    getDeadlineMeta,
    escapeHtml,
  };
})();
