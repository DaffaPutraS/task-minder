/* ==========================================================================
   TaskMinder — Interactive Calendar Controller (Fase 2)
   Live FullCalendar v6 with Drag & Drop reschedule, toggle done & priority.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  const calendarEl = document.getElementById('calendar');
  if (!calendarEl || typeof FullCalendar === 'undefined') return;

  const detailDrawer = document.getElementById('cal-detail-drawer');
  const formDrawer = document.getElementById('cal-form-drawer');
  const deleteDialog = document.getElementById('cal-delete-dialog');

  const form = document.getElementById('cal-task-form');
  const formTitle = document.getElementById('cal-form-title');
  const formSubtitle = document.getElementById('cal-form-subtitle');
  const formId = document.getElementById('cal-form-id');
  const formName = document.getElementById('cal-form-name');
  const formDate = document.getElementById('cal-form-date');
  const formDesc = document.getElementById('cal-form-desc');
  const formSubmit = document.getElementById('cal-form-submit');
  const descCount = document.getElementById('cal-desc-count');

  const PRIORITY_LABELS = { high: 'Tinggi', medium: 'Sedang', low: 'Rendah' };
  let activeEvent = null;

  function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  function updateDescCount() {
    if (descCount && formDesc) {
      descCount.textContent = `${formDesc.value.length} / 200`;
    }
  }

  function setPriorityRadio(val) {
    const target = form?.querySelector(`input[name="priority"][value="${val}"]`);
    if (target) target.checked = true;
  }

  function syncEventVisualClasses(fcEvent, dateStr, taskStatus) {
    const isDone = taskStatus === 'done';
    const meta = window.TaskMinderUI.getDeadlineMeta(dateStr);
    const visual = isDone ? 'done' : meta.status;
    fcEvent.setProp('classNames', ['tm-fc-event', `tm-fc-${visual}`]);
    fcEvent.setExtendedProp('date', dateStr);
    fcEvent.setExtendedProp('status', taskStatus);
    fcEvent.setExtendedProp('visual_state', visual);
  }

  function adjustActiveNavBadge(delta) {
    const navBadge = document.getElementById('nav-total-badge');
    if (!navBadge) return;
    const cur = parseInt(navBadge.textContent, 10) || 0;
    navBadge.textContent = Math.max(0, cur + delta);
  }

  formDesc?.addEventListener('input', updateDescCount);

  function openCreateDrawer(defaultDate) {
    delete form.dataset.submitting;
    form.action = 'proses/add.php';
    formTitle.textContent = 'Tambah Tugas Baru';
    formSubtitle.textContent = 'Tugas baru akan langsung muncul di kalender dan dashboard.';
    formId.value = '';
    formName.value = '';
    formDate.value = defaultDate || new Date().toISOString().split('T')[0];
    formDesc.value = '';
    setPriorityRadio('medium');
    formSubmit.disabled = false;
    formSubmit.classList.remove('is-loading');
    formSubmit.innerHTML = '<i class="ph ph-check"></i><span>Simpan Tugas</span>';
    updateDescCount();
    formDrawer.showModal();
    formName.focus();
  }

  function openEditDrawer(fcEvent) {
    const props = fcEvent.extendedProps || {};
    delete form.dataset.submitting;
    form.action = 'proses/edit.php';
    formTitle.textContent = 'Edit Tugas';
    formSubtitle.textContent = 'Ubah informasi, prioritas, atau tenggat waktu tugas.';
    formId.value = props.task_id || fcEvent.id;
    formName.value = fcEvent.title || '';
    formDate.value = props.date || fcEvent.startStr.slice(0, 10);
    formDesc.value = props.description || '';
    setPriorityRadio(props.priority || 'medium');
    formSubmit.disabled = false;
    formSubmit.classList.remove('is-loading');
    formSubmit.innerHTML = '<i class="ph ph-floppy-disk"></i><span>Simpan Perubahan</span>';
    updateDescCount();
    formDrawer.showModal();
    formName.focus();
  }

  function openDetailDrawer(fcEvent) {
    activeEvent = fcEvent;
    const props = fcEvent.extendedProps || {};
    const dateStr = props.date || fcEvent.startStr.slice(0, 10);
    const isDone = props.status === 'done';
    const priority = props.priority || 'medium';
    const meta = window.TaskMinderUI.getDeadlineMeta(dateStr);
    const badgeStatus = isDone ? 'done' : meta.status;
    const badgeLabel = isDone ? 'Selesai' : meta.label;

    document.getElementById('cal-detail-title').textContent = fcEvent.title || 'Detail Tugas';

    const badgeEl = document.getElementById('cal-detail-badge');
    badgeEl.className = `tm-badge tm-badge-${badgeStatus}`;
    badgeEl.innerHTML = `<span class="tm-badge-dot"></span>${window.TaskMinderUI.escapeHtml(badgeLabel)}`;

    const prioEl = document.getElementById('cal-detail-priority');
    if (prioEl) {
      prioEl.className = `priority-chip is-${priority}`;
      prioEl.textContent = `Prioritas ${PRIORITY_LABELS[priority] || 'Sedang'}`;
    }

    document.getElementById('cal-detail-date').textContent = meta.formattedDate;
    document.getElementById('cal-detail-desc').textContent = props.description || 'Tidak ada deskripsi.';

    const toggleBtn = document.getElementById('cal-detail-toggle');
    if (toggleBtn) {
      toggleBtn.innerHTML = isDone
        ? '<i class="ph ph-arrow-counter-clockwise"></i><span>Buka Kembali</span>'
        : '<i class="ph ph-check-circle"></i><span>Tandai Selesai</span>';
    }

    detailDrawer.showModal();
  }

  // Initialize FullCalendar v6 with live DB + Drag & Drop
  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: window.innerWidth < 680 ? 'listMonth' : 'dayGridMonth',
    locale: 'id',
    firstDay: 1,
    height: 'auto',
    dayMaxEvents: 3,
    editable: true,
    eventStartEditable: true,
    eventDurationEditable: false,
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,dayGridWeek,listMonth',
    },
    buttonText: {
      today: 'Hari Ini',
      month: 'Bulan',
      week: 'Minggu',
      list: 'Agenda',
    },
    noEventsContent: 'Belum ada tugas pada periode ini.',
    events: {
      url: 'proses/get_tasks.php',
      failure() {
        window.TaskMinderUI.toast('Gagal memuat jadwal tugas dari server.', 'error');
      },
    },
    dateClick(info) {
      openCreateDrawer(info.dateStr);
    },
    eventClick(info) {
      info.jsEvent.preventDefault();
      openDetailDrawer(info.event);
    },
    async eventDrop(info) {
      const fcEvent = info.event;
      const taskId = fcEvent.extendedProps?.task_id || fcEvent.id;
      const newDate = fcEvent.startStr.slice(0, 10);
      const taskStatus = fcEvent.extendedProps?.status || 'pending';

      try {
        const csrfToken = getCsrfToken();
        const body = new URLSearchParams({
          task_id: taskId,
          date: newDate,
          csrf_token: csrfToken,
        });
        const res = await fetch('proses/reschedule_task.php', {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken,
          },
          body,
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Reschedule gagal');

        syncEventVisualClasses(fcEvent, newDate, taskStatus);
        const meta = window.TaskMinderUI.getDeadlineMeta(newDate);
        window.TaskMinderUI.toast(`Tenggat "${fcEvent.title}" dipindahkan ke ${meta.formattedDate}.`, 'success');
      } catch (err) {
        info.revert();
        window.TaskMinderUI.toast('Gagal memindahkan tenggat tugas. Perubahan dikembalikan.', 'error');
      }
    },
  });

  calendar.render();

  window.addEventListener('resize', () => calendar.updateSize());

  // Quick create triggers + shortcut N
  document.querySelectorAll('[data-open-calendar-create]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openCreateDrawer();
    });
  });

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

  // Detail drawer: Toggle completion
  const detailToggleBtn = document.getElementById('cal-detail-toggle');
  detailToggleBtn?.addEventListener('click', async () => {
    if (!activeEvent) return;
    const fcEvent = activeEvent;
    const taskId = fcEvent.extendedProps?.task_id || fcEvent.id;
    const wasDone = fcEvent.extendedProps?.status === 'done';
    const nextStatus = wasDone ? 'pending' : 'done';
    const dateStr = fcEvent.extendedProps?.date || fcEvent.startStr.slice(0, 10);

    detailToggleBtn.disabled = true;
    try {
      const csrfToken = getCsrfToken();
      const body = new URLSearchParams({
        task_id: taskId,
        status: nextStatus,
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
      if (!res.ok || !data.ok) throw new Error('Toggle failed');

      syncEventVisualClasses(fcEvent, dateStr, nextStatus);
      adjustActiveNavBadge(nextStatus === 'done' ? -1 : 1);
      detailDrawer.close();
      window.TaskMinderUI.toast(
        nextStatus === 'done' ? 'Tugas ditandai selesai.' : 'Tugas dibuka kembali.',
        nextStatus === 'done' ? 'success' : 'info'
      );
    } catch (err) {
      window.TaskMinderUI.toast('Gagal mengubah status tugas.', 'error');
    } finally {
      detailToggleBtn.disabled = false;
    }
  });

  // Detail drawer: Edit & Delete
  document.getElementById('cal-detail-edit')?.addEventListener('click', () => {
    detailDrawer.close();
    if (activeEvent) openEditDrawer(activeEvent);
  });

  document.getElementById('cal-detail-delete')?.addEventListener('click', () => {
    detailDrawer.close();
    if (!activeEvent) return;
    document.getElementById('cal-delete-name').textContent = `"${activeEvent.title}"`;
    deleteDialog.showModal();
  });

  // Confirm delete via AJAX (POST + CSRF)
  const deleteConfirmBtn = document.getElementById('cal-delete-confirm');
  deleteConfirmBtn?.addEventListener('click', async () => {
    if (!activeEvent) return;
    const taskId = activeEvent.extendedProps?.task_id || activeEvent.id;
    const wasActive = activeEvent.extendedProps?.status !== 'done';

    deleteConfirmBtn.disabled = true;
    deleteConfirmBtn.innerHTML = '<span class="tm-btn-spinner" aria-hidden="true"></span><span>Menghapus...</span>';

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
      if (!res.ok || !data.ok) throw new Error(data.message || 'Delete failed');

      activeEvent.remove();
      deleteDialog.close();
      if (wasActive) adjustActiveNavBadge(-1);

      window.TaskMinderUI.toast('Tugas berhasil dihapus dari kalender.', 'success');
    } catch (err) {
      window.TaskMinderUI.toast('Gagal menghapus tugas. Silakan coba lagi.', 'error');
    } finally {
      deleteConfirmBtn.disabled = false;
      deleteConfirmBtn.innerHTML = '<i class="ph ph-trash"></i><span>Ya, Hapus</span>';
      activeEvent = null;
    }
  });
});
