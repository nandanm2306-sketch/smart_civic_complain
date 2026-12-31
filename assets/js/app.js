/**
 * Davangere Smart Civic System - Core Frontend Interactions
 */

(function () {
  'use strict';

  // Mobile Public Navbar Toggle
  const navToggle = document.getElementById('navToggle');
  const navMenuWrap = document.getElementById('navMenuWrap');
  if (navToggle && navMenuWrap) {
    navToggle.addEventListener('click', () => {
      navMenuWrap.classList.toggle('open');
      const expanded = navMenuWrap.classList.contains('open');
      navToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      const icon = navToggle.querySelector('i');
      if (icon) {
        icon.className = expanded ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
      }
    });
  }

  // Dashboard Sidebar Drawer Toggle (Mobile / Tablet)
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarClose = document.getElementById('sidebarClose');
  const dashSidebar = document.getElementById('dashSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');

  function openSidebar() {
    if (dashSidebar) dashSidebar.classList.add('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('open');
  }
  function closeSidebar() {
    if (dashSidebar) dashSidebar.classList.remove('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
  }

  if (sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

  // Notification Dropdown Toggle
  const notifBtn = document.getElementById('notifBtn');
  const notifPanel = document.getElementById('notifPanel');
  if (notifBtn && notifPanel) {
    notifBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      notifPanel.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (!notifPanel.contains(e.target) && e.target !== notifBtn) {
        notifPanel.classList.remove('open');
      }
    });
  }

  // FAQ Accordion
  document.querySelectorAll('.faq-question').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.faq-item');
      const isOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item.open').forEach((openItem) => openItem.classList.remove('open'));
      if (!isOpen) item.classList.add('open');
    });
  });

  // Password Visibility Toggle
  document.querySelectorAll('.password-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const icon = btn.querySelector('i');
      if (icon) icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
  });

  // Confirm Dialogs (SweetAlert2 with native fallback)
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      const title = el.getAttribute('data-confirm-title') || 'Confirm Action';
      if (typeof Swal !== 'undefined') {
        e.preventDefault();
        Swal.fire({
          title: title,
          text: msg,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#1769AA',
          cancelButtonColor: '#64748B',
          confirmButtonText: 'Yes, proceed',
        }).then((result) => {
          if (result.isConfirmed) {
            if (el.tagName === 'A') {
              window.location.href = el.href;
            } else if (el.form) {
              if (el.name && el.value) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = el.name;
                hidden.value = el.value;
                el.form.appendChild(hidden);
              }
              el.form.submit();
            }
          }
        });
      } else if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss toasts after 5.5s
  document.querySelectorAll('.toast').forEach((toast) => {
    const close = toast.querySelector('.toast-close');
    if (close) {
      close.addEventListener('click', () => toast.remove());
    }
    setTimeout(() => {
      if (toast.parentNode) {
        toast.style.transition = 'opacity 0.3s ease';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
      }
    }, 5500);
  });

  // Image Upload Live Preview
  document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const previewEl = document.getElementById(input.dataset.preview);
      if (!previewEl) return;
      previewEl.innerHTML = '';
      Array.from(input.files || []).forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
          const img = document.createElement('img');
          img.src = ev.target.result;
          img.alt = file.name;
          previewEl.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    });
  });

  // Evidence Image Lightbox Modal (SweetAlert2)
  document.querySelectorAll('.evidence-lightbox').forEach((img) => {
    img.addEventListener('click', () => {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: img.dataset.caption || 'Uploaded Evidence',
          imageUrl: img.src,
          imageAlt: img.alt || 'Evidence photo',
          showConfirmButton: true,
          confirmButtonText: 'Close',
          confirmButtonColor: '#102A43',
          width: 720,
        });
      } else {
        window.open(img.src, '_blank', 'noopener');
      }
    });
  });

  // Global Toast Helper
  window.showToast = function (message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    const iconMap = {
      success: 'fa-circle-check text-success',
      danger: 'fa-circle-xmark text-danger',
      warning: 'fa-triangle-exclamation',
      info: 'fa-circle-info',
    };
    toast.innerHTML = `<i class="fa-solid ${iconMap[type] || iconMap.info}"></i><div>${message}</div><button type="button" class="toast-close" aria-label="Close">&times;</button>`;
    toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
  };

  // Mark All Notifications Read (AJAX)
  const markReadBtn = document.getElementById('markAllNotifRead');
  if (markReadBtn) {
    markReadBtn.addEventListener('click', async () => {
      try {
        const endpoint = markReadBtn.dataset.url;
        const csrf = markReadBtn.dataset.csrf;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrf,
          },
          body: JSON.stringify({ action: 'mark_all_read' }),
        });
        const data = await res.json();
        if (data.success) {
          document.querySelectorAll('.notif-item.unread').forEach((el) => el.classList.remove('unread'));
          const badge = document.querySelector('.notif-count');
          if (badge) badge.remove();
          window.showToast('All notifications marked as read.', 'success');
        }
      } catch (err) {
        console.error(err);
      }
    });
  }
})();
