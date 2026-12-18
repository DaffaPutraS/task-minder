/* ==========================================================================
   TaskMinder — Dashboard Interactive Logic (Fase 2)
   Checklist toggle, live progress bar, priority filter, shortcut N & AJAX.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  const grid = document.getElementById('tasks-grid');
  if (!grid) return;

  const searchInput = document.getElementById('task-search');
  const priorityFilterEl = document.getElementById('priority-filter');
  const sortSelect = document.getElementById('task-sort');
  const filterPills = document.querySelectorAll('.filter-pill');
  const viewBtns = document.querySelectorAll('.view-btn');
  const emptyInitial = document.getElementById('empty-state-initial');
  const emptyFiltered = document.getElementById('empty-state-filtered');
  const resetFiltersBtn = document.getElementById('reset-filters-btn');
  const reminderBanner = document.getElementById('reminder-banner');
  const reminderMessage = document.getElementById('reminder-message');
  const reminderFocusBtn = document.getElementById('reminder-focus-btn');
  const reminderDismissBtn = document.getElementById('reminder-dismiss-btn');

  // Drawers & Modals
  const detailDrawer = document.getElementById('detail-drawer');
  const formDrawer = document.getElementById('task-form-drawer');
  const deleteDialog = document.getElementById('confirm-delete-dialog');

  const taskForm = document.getElementById('task-drawer-form');
  const formTitle = document.getElementById('form-drawer-title');
  const formSubtitle = document.getElementById('form-drawer-subtitle');
  const formTaskId = document.getElementById('form-task-id');
  const formTaskName = document.getElementById('form-task-name');
  const formTaskDate = document.getElementById('form-task-date');
  const formTaskDesc = document.getElementById('form-task-desc');
  const formSubmitBtn = document.getElementById('form-submit-btn');
  const descCharCount = document.getElementById('desc-char-count');

  const PRIORITY_WEIGHT = { high: 3, medium: 2, low: 1 };
  const PRIORITY_LABELS = { high: 'Tinggi', medium: 'Sedang', low: 'Rendah' };

  let activeFilter = 'all';
  let activeCard = null;
  let pendingDeleteCard = null;
  let reminderDismissed = false;

  const VIEW_KEY = 'taskminder_dashboard_view';

  function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  /* ---------- View Mode (Grid / List) ---------- */
  function setView(mode) {
    const isList = mode === 'list';
    grid.classList.toggle('is-list', isList);
    viewBtns.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.view === mode));
    localStorage.setItem(VIEW_KEY, mode);
  }

  const savedView = localStorage.getItem(VIEW_KEY);
  if (savedView === 'list' || savedView === 'grid') {
    setView(savedView);
  }

  viewBtns.forEach((btn) => {
    btn.addEventListener('click', () => setView(btn.dataset.view));
  });

  /* ---------- Card Helpers ---------- */
  function getCards() {
    return Array.from(grid.querySelectorAll('.task-card'));
  }

  function applyCardCompletionState(card, isDone) {
    const meta = window.TaskMinderUI.getDeadlineMeta(card.dataset.date);
    const nextVisual = isDone ? 'done' : meta.status;
    const nextBadge = isDone ? 'Selesai' : meta.label;

    card.dataset.done = isDone ? '1' : '0';
    card.dataset.status = nextVisual;
    card.dataset.badge = nextBadge;

    const badgeEl = card.querySelector('[data-card-badge]');
    if (badgeEl) {
      badgeEl.className = `tm-badge tm-badge-${nextVisual}`;
      badgeEl.innerHTML = `<span class="tm-badge-dot"></span>${window.TaskMinderUI.escapeHtml(nextBadge)}`;
    }

    const checkBtn = card.querySelector('.task-check-btn');
    if (checkBtn) {
      checkBtn.setAttribute('aria-pressed', String(isDone));
      checkBtn.setAttribute('aria-label', isDone ? 'Tandai belum selesai' : 'Tandai tugas selesai');
      checkBtn.title = isDone ? 'Buka kembali tugas' : 'Tandai selesai';
    }
  }

  function refreshCounts() {
    const cards = getCards();
    const counts = { all: cards.length, active: 0, soon: 0, overdue: 0, upcoming: 0, done: 0, dueToday: 0 };

    cards.forEach((card) => {
      const isDone = card.dataset.done === '1';
      if (isDone) {
        counts.done++;
      } else {
        counts.active++;
        const st = card.dataset.status;
        if (counts[st] !== undefined) counts[st]++;
        const meta = window.TaskMinderUI.getDeadlineMeta(card.dataset.date);
        if (meta.daysDiff === 0) counts.dueToday++;
      }
    });

    const pct = counts.all > 0 ? Math.round((counts.done / counts.all) * 100) : 0;

    const statActive = document.getElementById('stat-active');
    const statSoon = document.getElementById('stat-soon');
    const statOverdue = document.getElementById('stat-overdue');
    const navBadge = document.getElementById('nav-total-badge');
    const progPct = document.getElementById('progress-percent');
    const progFill = document.getElementById('progress-fill');
    const progMeta = document.getElementById('progress-meta');
    const progRole = document.getElementById('progress-bar-role');

    if (statActive) statActive.textContent = counts.active;
    if (statSoon) statSoon.textContent = counts.soon;
    if (statOverdue) statOverdue.textContent = counts.overdue;
    if (navBadge) navBadge.textContent = counts.active;
    if (progPct) progPct.textContent = `${pct}%`;
    if (progFill) progFill.style.width = `${pct}%`;
    if (progMeta) progMeta.textContent = `${counts.done} dari ${counts.all} tugas selesai`;
    if (progRole) progRole.setAttribute('aria-valuenow', String(pct));

    document.querySelectorAll('[data-count]').forEach((el) => {
      const key = el.dataset.count;
      if (counts[key] !== undefined) el.textContent = counts[key];
    });

    // Update Reminder Banner dynamically
    if (reminderBanner && reminderMessage) {
      const hasUrgent = counts.overdue > 0 || counts.dueToday > 0;
      reminderBanner.hidden = reminderDismissed || !hasUrgent;
      reminderBanner.classList.toggle('is-urgent', counts.overdue > 0);
      if (counts.overdue > 0 && counts.dueToday > 0) {
        reminderMessage.innerHTML = `Anda memiliki <strong>${counts.overdue} tugas terlewat</strong> dan <strong>${counts.dueToday} jatuh tempo hari ini</strong>.`;
      } else if (counts.overdue > 0) {
        reminderMessage.innerHTML = `Ada <strong>${counts.overdue} tugas yang sudah melewati tenggat</strong> dan belum diselesaikan.`;
      } else if (counts.dueToday > 0) {
        reminderMessage.innerHTML = `Anda memiliki <strong>${counts.dueToday} tugas jatuh tempo hari ini</strong>. Yuk selesaikan sebelum batas waktu.`;
      }
    }
  }

  function setStatusFilter(nextFilter) {
    activeFilter = nextFilter || 'all';
    filterPills.forEach((p) => {
      const active = p.dataset.filter === activeFilter;
      p.classList.toggle('is-active', active);
      p.setAttribute('aria-selected', String(active));
    });
    applyFilterAndSort();
  }

  function applyFilterAndSort() {
    const cards = getCards();
    const query = (searchInput?.value || '').trim().toLowerCase();
    const priorityVal = priorityFilterEl?.value || 'all';
    const sortMode = sortSelect?.value || 'date-asc';

    const sorted = [...cards].sort((a, b) => {
      // Keep active tasks ahead of done tasks in default view
      const doneDiff = Number(a.dataset.done === '1') - Number(b.dataset.done === '1');
      if (activeFilter === 'all' && doneDiff !== 0) return doneDiff;

      if (sortMode === 'title-asc') {
        return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'id');
      }
      if (sortMode === 'priority-desc') {
        const pDiff = (PRIORITY_WEIGHT[b.dataset.priority] || 2) - (PRIORITY_WEIGHT[a.dataset.priority] || 2);
        if (pDiff !== 0) return pDiff;
      }
      const dateA = a.dataset.date || '9999-12-31';
      const dateB = b.dataset.date || '9999-12-31';
      return sortMode === 'date-desc' ? dateB.localeCompare(dateA) : dateA.localeCompare(dateB);
    });

    sorted.forEach((card) => grid.appendChild(card));

    let visibleCount = 0;
    sorted.forEach((card) => {
      const matchesStatus = activeFilter === 'all' || card.dataset.status === activeFilter;
      const matchesPriority = priorityVal === 'all' || card.dataset.priority === priorityVal;
      const haystack = `${card.dataset.title || ''} ${card.dataset.description || ''}`.toLowerCase();
      const matchesQuery = !query || haystack.includes(query);

      const isVisible = matchesStatus && matchesPriority && matchesQuery;
      card.classList.toggle('is-hidden', !isVisible);
      if (isVisible) visibleCount++;
    });

    const totalCards = cards.length;
    if (emptyInitial) emptyInitial.hidden = totalCards > 0;
    if (emptyFiltered) emptyFiltered.hidden = !(totalCards > 0 && visibleCount === 0);
  }

  filterPills.forEach((pill) => {
    pill.addEventListener('click', () => setStatusFilter(pill.dataset.filter || 'all'));
  });

  searchInput?.addEventListener('input', applyFilterAndSort);
  priorityFilterEl?.addEventListener('change', applyFilterAndSort);
  sortSelect?.addEventListener('change', applyFilterAndSort);

  resetFiltersBtn?.addEventListener('click', () => {
    if (searchInput) searchInput.value = '';
    if (priorityFilterEl) priorityFilterEl.value = 'all';
    setStatusFilter('all');
  });

  reminderFocusBtn?.addEventListener('click', () => {
    const overdueCount = getCards().filter((c) => c.dataset.status === 'overdue').length;
    setStatusFilter(overdueCount > 0 ? 'overdue' : 'soon');
  });

  reminderDismissBtn?.addEventListener('click', () => {
    reminderDismissed = true;
    if (reminderBanner) reminderBanner.hidden = true;
  });

  /* ---------- Toggle Task Completion via AJAX ---------- */
  async function toggleTaskCompletion(card) {
    if (!card || card.dataset.toggling === '1') return;
    card.dataset.toggling = '1';

    const wasDone = card.dataset.done === '1';
    const nextDone = !wasDone;

    // Optimistic UI update
    applyCardCompletionState(card, nextDone);
    refreshCounts();
    applyFilterAndSort();

    try {
      const csrfToken = getCsrfToken();
      const body = new URLSearchParams({
        task_id: card.dataset.taskId || '',
        status: nextDone ? 'done' : 'pending',
        csrf_token: csrfToken,
      });

      const res = await fetch('proses/toggle_task.php', {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': csrfToken,
        },
        body,
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'Toggle gagal');

      window.TaskMinderUI.toast(
        nextDone ? 'Tugas ditandai selesai.' : 'Tugas dibuka kembali.',
        nextDone ? 'success' : 'info'
      );
    } catch (err) {
      // Revert optimistic state
      applyCardCompletionState(card, wasDone);
      refreshCounts();
      applyFilterAndSort();
      window.TaskMinderUI.toast('Gagal memperbarui status tugas. Silakan coba lagi.', 'error');
    } finally {
      delete card.dataset.toggling;
    }
  }

  /* ---------- Char Counter ---------- */
  function updateCharCount() {
    if (descCharCount && formTaskDesc) {
      descCharCount.textContent = `${formTaskDesc.value.length} / 200`;
    }
  }

  formTaskDesc?.addEventListener('input', updateCharCount);

  function setPriorityRadio(value) {
    const target = taskForm?.querySelector(`input[name="priority"][value="${value}"]`);
    if (target) target.checked = true;
  }

  /* ---------- Drawers & Modals ---------- */
  function openCreateDrawer() {
    if (!formDrawer || !taskForm) return;
    delete taskForm.dataset.submitting;
    taskForm.action = 'proses/add.php';
    formTitle.textContent = 'Tambah Tugas Baru';
    formSubtitle.textContent = 'Catat tugas baru lengkap dengan prioritas dan tenggatnya.';
    formTaskId.value = '';
    formTaskName.value = '';
    formTaskDate.value = new Date().toISOString().split('T')[0];
    formTaskDesc.value = '';
    setPriorityRadio('medium');
    formSubmitBtn.disabled = false;
    formSubmitBtn.classList.remove('is-loading');
    formSubmitBtn.innerHTML = '<i class="ph ph-check"></i><span>Simpan Tugas</span>';
    updateCharCount();
    formDrawer.showModal();
    formTaskName.focus();
  }

  function openEditDrawer(card) {
    if (!formDrawer || !taskForm || !card) return;
    delete taskForm.dataset.submitting;
    taskForm.action = 'proses/edit.php';
    formTitle.textContent = 'Edit Tugas';
    formSubtitle.textContent = 'Perbarui judul, prioritas, tenggat waktu, atau deskripsi.';
    formTaskId.value = card.dataset.taskId || '';
    formTaskName.value = card.dataset.title || '';
    formTaskDate.value = card.dataset.date || '';
    formTaskDesc.value = card.dataset.description || '';
    setPriorityRadio(card.dataset.priority || 'medium');
    formSubmitBtn.disabled = false;
    formSubmitBtn.classList.remove('is-loading');
    formSubmitBtn.innerHTML = '<i class="ph ph-floppy-disk"></i><span>Simpan Perubahan</span>';
    updateCharCount();
    formDrawer.showModal();
    formTaskName.focus();
  }

  function openDetailDrawer(card) {
    if (!detailDrawer || !card) return;
    activeCard = card;
    const status = card.dataset.status || 'upcoming';
    const priority = card.dataset.priority || 'medium';
    const isDone = card.dataset.done === '1';

    document.getElementById('detail-drawer-title').textContent = card.dataset.title || 'Detail Tugas';
    const badgeEl = document.getElementById('detail-badge');
    badgeEl.className = `tm-badge tm-badge-${status}`;
    badgeEl.innerHTML = `<span class="tm-badge-dot"></span>${window.TaskMinderUI.escapeHtml(card.dataset.badge || '')}`;

    const prioEl = document.getElementById('detail-priority');
    if (prioEl) {
      prioEl.className = `priority-chip is-${priority}`;
      prioEl.textContent = `Prioritas ${PRIORITY_LABELS[priority] || 'Sedang'}`;
    }

    document.getElementById('detail-date').textContent = card.dataset.formattedDate || card.dataset.date || '-';
    document.getElementById('detail-description').textContent = card.dataset.description || 'Tidak ada deskripsi.';

    const toggleBtn = document.getElementById('detail-toggle-btn');
    if (toggleBtn) {
      toggleBtn.innerHTML = isDone
        ? '<i class="ph ph-arrow-counter-clockwise"></i><span>Buka Kembali</span>'
        : '<i class="ph ph-check-circle"></i><span>Tandai Selesai</span>';
    }

    detailDrawer.showModal();
  }

  function openDeleteConfirm(card) {
    if (!deleteDialog || !card) return;
    pendingDeleteCard = card;
    document.getElementById('confirm-delete-name').textContent = `"${card.dataset.title || 'Tugas ini'}"`;
    deleteDialog.showModal();
  }

  // Create triggers
  document.querySelectorAll('[data-open-create]').forEach((trigger) => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      openCreateDrawer();
    });
  });

  // Keyboard shortcut: press N to create a new task
  document.addEventListener('keydown', (e) => {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    const tag = document.activeElement?.tagName;
    const isTyping = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable;
    const anyDialogOpen = document.querySelector('dialog[open]') !== null;

    if (e.key.toLowerCase() === 'n' && !isTyping && !anyDialogOpen) {
      e.preventDefault();
      openCreateDrawer();
    }
  });

  // Card clicks & quick actions
  grid.addEventListener('click', (e) => {
    const card = e.target.closest('.task-card');
    if (!card) return;

    const actionBtn = e.target.closest('[data-action]');
    if (actionBtn) {
      e.stopPropagation();
      const action = actionBtn.dataset.action;
      if (action === 'toggle') toggleTaskCompletion(card);
      else if (action === 'detail') openDetailDrawer(card);
      else if (action === 'edit') openEditDrawer(card);
      else if (action === 'delete') openDeleteConfirm(card);
      return;
    }

    openDetailDrawer(card);
  });

  grid.addEventListener('keydown', (e) => {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('task-card')) {
      e.preventDefault();
      openDetailDrawer(e.target);
    }
  });

  // Detail drawer actions
  document.getElementById('detail-toggle-btn')?.addEventListener('click', async () => {
    const targetCard = activeCard;
    detailDrawer.close();
    if (targetCard) await toggleTaskCompletion(targetCard);
  });

  document.getElementById('detail-edit-btn')?.addEventListener('click', () => {
    detailDrawer.close();
    if (activeCard) openEditDrawer(activeCard);
  });

  document.getElementById('detail-delete-btn')?.addEventListener('click', () => {
    detailDrawer.close();
    if (activeCard) openDeleteConfirm(activeCard);
  });

  // AJAX Delete execution (POST + CSRF)
  const confirmDeleteBtn = document.getElementById('confirm-delete-submit');
  confirmDeleteBtn?.addEventListener('click', async () => {
    if (!pendingDeleteCard) return;
    const card = pendingDeleteCard;
    const taskId = card.dataset.taskId;

    confirmDeleteBtn.disabled = true;
    confirmDeleteBtn.innerHTML = '<span class="tm-btn-spinner" aria-hidden="true"></span><span>Menghapus...</span>';

    try {
      const csrfToken = getCsrfToken();
      const body = new URLSearchParams({ task_id: taskId, csrf_token: csrfToken });
      const res = await fetch('proses/hapus_task.php', {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': csrfToken,
        },
        body,
      });
      const data = await res.json();

      if (!res.ok || !data.ok) {
        throw new Error(data.message || 'Gagal menghapus tugas');
      }

      deleteDialog.close();
      card.classList.add('is-removing');
      window.setTimeout(() => {
        card.remove();
        refreshCounts();
        applyFilterAndSort();
      }, 230);

      window.TaskMinderUI.toast('Tugas berhasil dihapus dari daftar.', 'success');
    } catch (err) {
      window.TaskMinderUI.toast('Tidak dapat menghapus tugas. Coba muat ulang halaman.', 'error');
    } finally {
      confirmDeleteBtn.disabled = false;
      confirmDeleteBtn.innerHTML = '<i class="ph ph-trash"></i><span>Ya, Hapus</span>';
      pendingDeleteCard = null;
    }
  });
});
