(() => {
  if (!document.querySelector('link[href$="theme.css"]') && document.currentScript?.src) {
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
  document.querySelectorAll('.table-wrap').forEach((wrapper) => {
    wrapper.tabIndex = 0;
    wrapper.setAttribute('role', 'region');
    wrapper.setAttribute('aria-label', 'Scrollable data table');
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

  const actionIcons = new Map([
    ['approve', 'circle-check'], ['complete', 'badge-check'], ['cancel', 'circle-x'], ['reject', 'circle-x'],
    ['edit', 'pencil'], ['remove', 'trash-2'], ['delete', 'trash-2'], ['search', 'search'], ['filter', 'list-filter'],
    ['profile', 'user-round'], ['save', 'save'], ['add', 'plus'], ['create', 'plus'], ['view', 'eye'],
    ['activate', 'circle-check'], ['deactivate', 'circle-off'], ['enable', 'circle-check'], ['disable', 'circle-off'],
    ['manage schedules', 'clock-3'], ['close', 'x'], ['view all', 'arrow-right']
  ]);
  document.querySelectorAll('.btn, button').forEach((control) => {
    if (control.matches('.menu, .alert-close, [data-password-toggle]') || control.querySelector('svg, [data-lucide]')) return;
    const label = control.textContent.trim().toLowerCase();
    const match = [...actionIcons].find(([key]) => label === key || label.startsWith(`${key} `));
    if (!match) return;
    const icon = document.createElement('i');
    icon.dataset.lucide = match[1];
    icon.setAttribute('aria-hidden', 'true');
    control.prepend(icon);
  });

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
