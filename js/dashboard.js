/* ==========================================================================
   TaskMinder — Dashboard Interactive Logic
   Live search, filter, sort, Grid/List view, Detail/Form drawers & AJAX delete.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  const grid = document.getElementById('tasks-grid');
  if (!grid) return;

  const searchInput = document.getElementById('task-search');
  const sortSelect = document.getElementById('task-sort');
  const filterPills = document.querySelectorAll('.filter-pill');
  const viewBtns = document.querySelectorAll('.view-btn');
  const emptyInitial = document.getElementById('empty-state-initial');
  const emptyFiltered = document.getElementById('empty-state-filtered');
  const resetFiltersBtn = document.getElementById('reset-filters-btn');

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

  let activeFilter = 'all';
  let activeCard = null;
  let pendingDeleteCard = null;

  const VIEW_KEY = 'taskminder_dashboard_view';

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

  /* ---------- Filter, Search & Sort ---------- */
  function getCards() {
    return Array.from(grid.querySelectorAll('.task-card'));
  }

  function refreshCounts() {
    const cards = getCards();
    const counts = { all: cards.length, soon: 0, overdue: 0, upcoming: 0 };

    cards.forEach((card) => {
      const st = card.dataset.status;
      if (counts[st] !== undefined) counts[st]++;
    });

    const statTotal = document.getElementById('stat-total');
    const statSoon = document.getElementById('stat-soon');
    const statOverdue = document.getElementById('stat-overdue');
    const navBadge = document.getElementById('nav-total-badge');

    if (statTotal) statTotal.textContent = counts.all;
    if (statSoon) statSoon.textContent = counts.soon;
    if (statOverdue) statOverdue.textContent = counts.overdue;
    if (navBadge) navBadge.textContent = counts.all;

    document.querySelectorAll('[data-count]').forEach((el) => {
      const key = el.dataset.count;
      if (counts[key] !== undefined) el.textContent = counts[key];
    });
  }

  function applyFilterAndSort() {
    const cards = getCards();
    const query = (searchInput?.value || '').trim().toLowerCase();
    const sortMode = sortSelect?.value || 'date-asc';

    // Sort DOM nodes
    const sorted = [...cards].sort((a, b) => {
      if (sortMode === 'title-asc') {
        return (a.dataset.title || '').localeCompare(b.dataset.title || '', 'id');
      }
      const dateA = a.dataset.date || '9999-12-31';
      const dateB = b.dataset.date || '9999-12-31';
      return sortMode === 'date-desc'
        ? dateB.localeCompare(dateA)
        : dateA.localeCompare(dateB);
    });

    sorted.forEach((card) => grid.appendChild(card));

    let visibleCount = 0;
    sorted.forEach((card) => {
      const matchesFilter = activeFilter === 'all' || card.dataset.status === activeFilter;
      const haystack = `${card.dataset.title || ''} ${card.dataset.description || ''}`.toLowerCase();
      const matchesQuery = !query || haystack.includes(query);

      const isVisible = matchesFilter && matchesQuery;
      card.classList.toggle('is-hidden', !isVisible);
      if (isVisible) visibleCount++;
    });

    const totalCards = cards.length;
    if (emptyInitial) emptyInitial.hidden = totalCards > 0;
    if (emptyFiltered) emptyFiltered.hidden = !(totalCards > 0 && visibleCount === 0);
  }

  filterPills.forEach((pill) => {
    pill.addEventListener('click', () => {
      activeFilter = pill.dataset.filter || 'all';
      filterPills.forEach((p) => {
        const active = p === pill;
        p.classList.toggle('is-active', active);
        p.setAttribute('aria-selected', String(active));
      });
      applyFilterAndSort();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyFilterAndSort);
  }

  if (sortSelect) {
    sortSelect.addEventListener('change', applyFilterAndSort);
  }

  if (resetFiltersBtn) {
    resetFiltersBtn.addEventListener('click', () => {
      if (searchInput) searchInput.value = '';
      activeFilter = 'all';
      filterPills.forEach((p) => {
        const active = p.dataset.filter === 'all';
        p.classList.toggle('is-active', active);
        p.setAttribute('aria-selected', String(active));
      });
      applyFilterAndSort();
    });
  }

  /* ---------- Char Counter ---------- */
  function updateCharCount() {
    if (descCharCount && formTaskDesc) {
      descCharCount.textContent = `${formTaskDesc.value.length} / 200`;
    }
  }

  if (formTaskDesc) {
    formTaskDesc.addEventListener('input', updateCharCount);
  }

  /* ---------- Open Create / Edit / Detail / Delete ---------- */
  function openCreateDrawer() {
    if (!formDrawer || !taskForm) return;
    taskForm.action = 'proses/add.php';
    formTitle.textContent = 'Tambah Tugas Baru';
    formSubtitle.textContent = 'Catat tugas baru lengkap dengan tanggal tenggatnya.';
    formTaskId.value = '';
    formTaskName.value = '';
    formTaskDate.value = new Date().toISOString().split('T')[0];
    formTaskDesc.value = '';
    formSubmitBtn.innerHTML = '<i class="ph ph-check"></i><span>Simpan Tugas</span>';
    updateCharCount();
    formDrawer.showModal();
    formTaskName.focus();
  }

  function openEditDrawer(card) {
    if (!formDrawer || !taskForm || !card) return;
    taskForm.action = 'proses/edit.php';
    formTitle.textContent = 'Edit Tugas';
    formSubtitle.textContent = 'Perbarui judul, tenggat waktu, atau deskripsi tugas.';
    formTaskId.value = card.dataset.taskId || '';
    formTaskName.value = card.dataset.title || '';
    formTaskDate.value = card.dataset.date || '';
    formTaskDesc.value = card.dataset.description || '';
    formSubmitBtn.innerHTML = '<i class="ph ph-floppy-disk"></i><span>Simpan Perubahan</span>';
    updateCharCount();
    formDrawer.showModal();
    formTaskName.focus();
  }

  function openDetailDrawer(card) {
    if (!detailDrawer || !card) return;
    activeCard = card;
    const status = card.dataset.status || 'upcoming';

    document.getElementById('detail-drawer-title').textContent = card.dataset.title || 'Detail Tugas';
    const badgeEl = document.getElementById('detail-badge');
    badgeEl.className = `tm-badge tm-badge-${status}`;
    badgeEl.innerHTML = `<span class="tm-badge-dot"></span>${window.TaskMinderUI.escapeHtml(card.dataset.badge || '')}`;
    document.getElementById('detail-date').textContent = card.dataset.formattedDate || card.dataset.date || '-';
    document.getElementById('detail-description').textContent = card.dataset.description || 'Tidak ada deskripsi.';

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

  // Card clicks & quick actions
  grid.addEventListener('click', (e) => {
    const card = e.target.closest('.task-card');
    if (!card) return;

    const actionBtn = e.target.closest('[data-action]');
    if (actionBtn) {
      e.stopPropagation();
      const action = actionBtn.dataset.action;
      if (action === 'detail') openDetailDrawer(card);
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
  const detailEditBtn = document.getElementById('detail-edit-btn');
  const detailDeleteBtn = document.getElementById('detail-delete-btn');

  if (detailEditBtn) {
    detailEditBtn.addEventListener('click', () => {
      detailDrawer.close();
      if (activeCard) openEditDrawer(activeCard);
    });
  }

  if (detailDeleteBtn) {
    detailDeleteBtn.addEventListener('click', () => {
      detailDrawer.close();
      if (activeCard) openDeleteConfirm(activeCard);
    });
  }

  // AJAX Delete execution
  const confirmDeleteBtn = document.getElementById('confirm-delete-submit');
  if (confirmDeleteBtn) {
    confirmDeleteBtn.addEventListener('click', async () => {
      if (!pendingDeleteCard) return;
      const card = pendingDeleteCard;
      const taskId = card.dataset.taskId;

      confirmDeleteBtn.disabled = true;
      confirmDeleteBtn.innerHTML = '<i class="ph ph-spinner"></i><span>Menghapus...</span>';

      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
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
  }
});
