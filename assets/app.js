(() => {
  if (!document.querySelector('link[href$="theme.css"], link[href*="theme.css?"]') && document.currentScript?.src) {
    const theme = document.createElement('link');
    theme.rel = 'stylesheet';
    theme.href = new URL('theme.css', document.currentScript.src).href;
    document.head.appendChild(theme);
  }
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const body = document.body;
  const menu = document.querySelector('.menu');
  const closeNavigation = () => {
    body.classList.remove('nav-open');
    menu?.setAttribute('aria-expanded', 'false');
  };

  menu?.addEventListener('click', () => {
    const open = body.classList.toggle('nav-open');
    menu.setAttribute('aria-expanded', String(open));
  });
  document.querySelectorAll('[data-nav-close]').forEach((el) => el.addEventListener('click', closeNavigation));
  const logoutDialog = document.getElementById('logout-dialog');
  const patientDialog = document.querySelector('[data-patient-dialog]');
  if (patientDialog && typeof patientDialog.showModal === 'function') {
    patientDialog.removeAttribute('open');
    patientDialog.showModal();
    patientDialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      window.location.assign(patientDialog.dataset.closeUrl);
    });
  }
  document.querySelectorAll('dialog.entry-dialog').forEach((dialog) => {
    if (typeof dialog.showModal !== 'function') return;
    if (dialog.open) {
      dialog.removeAttribute('open');
      dialog.showModal();
      dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        window.location.assign(dialog.querySelector('[data-close-entry-dialog]').href);
      });
    } else {
      const trigger = document.querySelector(`[data-open-entry-dialog][aria-controls="${dialog.id}"]`);
      trigger?.addEventListener('click', (event) => {
        event.preventDefault();
        dialog.showModal();
      });
      dialog.querySelectorAll('[data-close-entry-dialog]').forEach((link) => {
        link.addEventListener('click', (event) => {
          event.preventDefault();
          dialog.close();
        });
      });
    }
  });
  document.querySelector('[aria-controls="logout-dialog"]')?.addEventListener('click', () => {
    logoutDialog?.showModal();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !logoutDialog?.open) closeNavigation();
  });

  document.querySelectorAll('[data-modal]').forEach((modal) => {
    if (modal.parentElement !== document.body) document.body.appendChild(modal);
  });

  const openModal = (modal) => {
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    body.classList.add('modal-open');
    window.setTimeout(() => modal.querySelector('.modal-panel')?.focus(), reduceMotion ? 0 : 50);
  };
  const closeModal = (modal) => {
    if (!modal) return;
    if (modal.dataset.modalEdit === 'true') {
      window.location.href = window.location.pathname;
      return;
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    body.classList.remove('modal-open');
  };
  document.querySelectorAll('[data-modal-open]').forEach((control) => control.addEventListener('click', () => {
    openModal(document.getElementById(control.dataset.modalOpen));
  }));
  document.querySelectorAll('[data-modal-close]').forEach((control) => control.addEventListener('click', () => closeModal(control.closest('[data-modal]'))));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !logoutDialog?.open) closeModal(document.querySelector('[data-modal].is-open'));
  });
  const initialModal = document.querySelector('[data-modal].is-open');
  if (initialModal) {
    body.classList.add('modal-open');
    window.setTimeout(() => initialModal.querySelector('.modal-panel')?.focus(), reduceMotion ? 0 : 50);
  }

  document.querySelectorAll('[data-confirm]').forEach((el) => el.addEventListener('click', (event) => {
    if (!window.confirm(el.dataset.confirm)) event.preventDefault();
  }));

  document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    button.textContent = input.type === 'password' ? 'Show' : 'Hide';
    button.setAttribute('aria-pressed', String(input.type !== 'password'));
  }));

  document.querySelectorAll('.alert').forEach((alert) => {
    if (!alert.hasAttribute('role')) alert.setAttribute('role', alert.classList.contains('error') ? 'alert' : 'status');
    if (!alert.querySelector('.alert-close')) {
      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'alert-close';
      close.setAttribute('aria-label', 'Dismiss notification');
      close.innerHTML = '<i data-lucide="x" aria-hidden="true"></i>';
      alert.appendChild(close);
    }
    const dismiss = () => {
      alert.classList.add('is-leaving');
      window.setTimeout(() => alert.remove(), reduceMotion ? 0 : 220);
    };
    alert.querySelector('.alert-close')?.addEventListener('click', dismiss);
    window.setTimeout(dismiss, 6000);
  });

  document.querySelectorAll('input[placeholder]:not([aria-label])').forEach((input) => input.setAttribute('aria-label', input.placeholder));
  document.querySelectorAll('.filters select:not([aria-label])').forEach((select) => {
    select.setAttribute('aria-label', select.options[0]?.textContent.trim() || select.name || 'Filter');
  });
  document.querySelectorAll('.table-wrap, .appointments-table-wrap, .dashboard-table-wrap').forEach((wrapper) => {
    wrapper.tabIndex = 0;
    wrapper.setAttribute('role', 'region');
    const section = wrapper.closest('section, dialog');
    const heading = wrapper.closest('.patient-profile-dialog')
      ? section?.querySelector('h3')
      : section?.querySelector('h2');
    wrapper.setAttribute('aria-label', heading?.textContent.trim() || 'Scrollable data table');
  });

  document.querySelectorAll('form[method="post"]').forEach((form) => form.addEventListener('submit', () => {
    if (!form.checkValidity()) return;
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (!button || button.dataset.noLoading !== undefined) return;
    button.classList.add('is-loading');
    button.setAttribute('aria-busy', 'true');
  }));

  if (!reduceMotion) {
    document.querySelectorAll('.stat strong').forEach((element) => {
      const target = Number(element.textContent.replace(/[^0-9.-]/g, ''));
      if (!Number.isFinite(target) || target <= 0) return;
      const duration = 650;
      const start = performance.now();
      const tick = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = Math.round(target * eased).toLocaleString();
        if (progress < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    });
    document.querySelectorAll('tbody tr').forEach((row, index) => {
      row.style.setProperty('--row-index', Math.min(index, 9));
      row.classList.add('row-enter');
    });
  }

  const renderIcons = () => window.lucide?.createIcons({ attrs: { 'stroke-width': 1.9 } });
  if (window.lucide) {
    renderIcons();
  } else {
    const icons = document.createElement('script');
    icons.src = 'https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js';
    icons.onload = renderIcons;
    document.head.appendChild(icons);
  }
})();
