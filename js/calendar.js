/* ==========================================================================
   TaskMinder — Interactive Calendar Controller
   Connects FullCalendar v6 to proses/get_tasks.php with click-to-add & drawers.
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

  let activeEvent = null;

  function updateDescCount() {
    if (descCount && formDesc) {
      descCount.textContent = `${formDesc.value.length} / 200`;
    }
  }

  if (formDesc) {
    formDesc.addEventListener('input', updateDescCount);
  }

  function openCreateDrawer(defaultDate) {
    form.action = 'proses/add.php';
    formTitle.textContent = 'Tambah Tugas Baru';
    formSubtitle.textContent = 'Tugas baru akan langsung muncul di kalender Anda.';
    formId.value = '';
    formName.value = '';
    formDate.value = defaultDate || new Date().toISOString().split('T')[0];
    formDesc.value = '';
    formSubmit.innerHTML = '<i class="ph ph-check"></i><span>Simpan Tugas</span>';
    updateDescCount();
    formDrawer.showModal();
    formName.focus();
  }

  function openEditDrawer(fcEvent) {
    const props = fcEvent.extendedProps || {};
    form.action = 'proses/edit.php';
    formTitle.textContent = 'Edit Tugas';
    formSubtitle.textContent = 'Ubah informasi atau geser tenggat waktu tugas.';
    formId.value = props.task_id || fcEvent.id;
    formName.value = fcEvent.title || '';
    formDate.value = props.date || fcEvent.startStr.slice(0, 10);
    formDesc.value = props.description || '';
    formSubmit.innerHTML = '<i class="ph ph-floppy-disk"></i><span>Simpan Perubahan</span>';
    updateDescCount();
    formDrawer.showModal();
    formName.focus();
  }

  function openDetailDrawer(fcEvent) {
    activeEvent = fcEvent;
    const props = fcEvent.extendedProps || {};
    const dateStr = props.date || fcEvent.startStr.slice(0, 10);
    const meta = window.TaskMinderUI.getDeadlineMeta(dateStr);

    document.getElementById('cal-detail-title').textContent = fcEvent.title || 'Detail Tugas';
    const badgeEl = document.getElementById('cal-detail-badge');
    badgeEl.className = `tm-badge tm-badge-${meta.status}`;
    badgeEl.innerHTML = `<span class="tm-badge-dot"></span>${window.TaskMinderUI.escapeHtml(meta.label)}`;
    document.getElementById('cal-detail-date').textContent = meta.formattedDate;
    document.getElementById('cal-detail-desc').textContent = props.description || 'Tidak ada deskripsi.';

    detailDrawer.showModal();
  }

  // Initialize FullCalendar with live database events
  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: window.innerWidth < 680 ? 'listMonth' : 'dayGridMonth',
    locale: 'id',
    firstDay: 1,
    height: 'auto',
    dayMaxEvents: 3,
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
  });

  calendar.render();

  // Recalculate calendar size when sidebar toggles
  window.addEventListener('resize', () => calendar.updateSize());

  // Quick create triggers
  document.querySelectorAll('[data-open-calendar-create]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openCreateDrawer();
    });
  });

  // Detail drawer actions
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

  // Confirm delete via AJAX
  const deleteConfirmBtn = document.getElementById('cal-delete-confirm');
  deleteConfirmBtn?.addEventListener('click', async () => {
    if (!activeEvent) return;
    const taskId = activeEvent.extendedProps?.task_id || activeEvent.id;

    deleteConfirmBtn.disabled = true;
    deleteConfirmBtn.innerHTML = '<i class="ph ph-spinner"></i><span>Menghapus...</span>';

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
      if (!res.ok || !data.ok) throw new Error(data.message || 'Delete failed');

      activeEvent.remove();
      deleteDialog.close();

      const navBadge = document.getElementById('nav-total-badge');
      if (navBadge) {
        const nextVal = Math.max(0, (parseInt(navBadge.textContent, 10) || 1) - 1);
        navBadge.textContent = nextVal;
      }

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
