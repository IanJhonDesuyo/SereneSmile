(() => {
  const form = document.querySelector('.appointments-form');
  if (!form) return;

  const date = form.elements.appointment_date;
  const dentist = form.elements.dentist_id;
  const patient = form.elements.patient_id;
  const intake = document.getElementById('patient-intake');
  const newPatient = document.getElementById('appointment-new-patient');
  const submit = form.querySelector('button[type="submit"]');
  const status = document.getElementById('dentist-availability');
  let request;
  let existingPatient = '';

  function toggleIntake() {
    const isNew = patient.value === 'new';
    if (!isNew) existingPatient = patient.value;
    intake.hidden = !isNew;
    intake.disabled = !isNew;
    newPatient?.setAttribute('aria-expanded', String(isNew));
    if (newPatient) newPatient.textContent = isNew ? 'Use existing patient' : 'Add new patient';
  }
  patient.addEventListener('change', toggleIntake);
  newPatient?.addEventListener('click', () => {
    patient.value = patient.value === 'new' ? existingPatient : 'new';
    toggleIntake();
    if (patient.value === 'new') {
      intake.querySelector('[name="first_name"]')?.focus();
    } else {
      patient.focus();
    }
  });
  toggleIntake();

  function reset(message, state) {
    dentist.dataset.availability = state;
    dentist.replaceChildren(new Option(message, ''));
    dentist.disabled = true;
    submit.disabled = true;
  }

  async function loadDentists(preferredDentist = '') {
    request?.abort();
    status.textContent = '';
    if (!date.value || !date.validity.valid) {
      reset('Choose a valid date first', 'idle');
      return;
    }

    request = new AbortController();
    const { signal } = request;
    reset('Checking availability…', 'loading');
    const endpoint = new URL(window.location.href);
    endpoint.search = new URLSearchParams({ available_dentists: date.value });
    endpoint.hash = '';

    try {
      const response = await fetch(endpoint, { signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) throw new Error('Availability lookup failed');
      const available = await response.json();
      if (!Array.isArray(available)) throw new Error('Unexpected availability response');
      if (signal.aborted) return;

      if (available.length === 0) {
        reset('No dentists available', 'empty');
        status.textContent = 'Choose another date.';
        return;
      }

      dentist.replaceChildren(new Option('Select dentist', ''));
      for (const { id, name } of available) {
        dentist.add(new Option(`Dr. ${name}`, String(id), false, String(id) === preferredDentist));
      }
      dentist.disabled = false;
      dentist.dataset.availability = 'ready';
      submit.disabled = false;
    } catch {
      if (signal.aborted) return;
      reset('Availability unavailable', 'error');
      status.textContent = 'Could not load dentists. Choose another date or refresh the page.';
    }
  }

  date.addEventListener('change', () => loadDentists());
  loadDentists(dentist.dataset.selected);
  initCalendar(date);

  function initCalendar(input) {
    const calendar = document.getElementById('appointment-calendar');
    const toggle = document.getElementById('appointment-calendar-toggle');
    if (!calendar || !toggle) return;

    const label = document.getElementById('appointment-calendar-value');
    const heading = document.getElementById('appointment-calendar-month');
    const grid = document.getElementById('appointment-calendar-days');
    const message = document.getElementById('appointment-calendar-status');
    const previous = document.getElementById('appointment-calendar-previous');
    const next = document.getElementById('appointment-calendar-next');
    const firstMonth = input.min.slice(0, 7);
    const monthFormat = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric', timeZone: 'UTC' });
    const dateFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeZone: 'UTC' });
    const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    let month;
    let monthRequest;

    function updateLabel() {
      label.textContent = input.value ? dateFormat.format(new Date(input.value)) : 'Choose a date';
      toggle.setAttribute('aria-label', 'Appointment date: ' + label.textContent);
    }

    function drawDays(first, available) {
      const cells = weekdays.map((name) => {
        const weekday = document.createElement('span');
        weekday.className = 'appointment-calendar-weekday';
        weekday.setAttribute('aria-label', name);
        weekday.textContent = name.slice(0, 3);
        return weekday;
      });
      for (let blank = 0; blank < first.getUTCDay(); blank++) {
        cells.push(document.createElement('span'));
      }

      const last = new Date(first);
      last.setUTCMonth(last.getUTCMonth() + 1, 0);
      for (let day = 1; day <= last.getUTCDate(); day++) {
        const value = month + '-' + String(day).padStart(2, '0');
        const cell = document.createElement('button');
        cell.type = 'button';
        cell.className = 'appointment-calendar-day';
        cell.textContent = day;
        cell.disabled = !available.has(value);
        cell.setAttribute('aria-pressed', String(input.value === value));
        const availability = cell.disabled ? 'Unavailable' : 'Available';
        cell.setAttribute('aria-label', dateFormat.format(new Date(value)) + '. ' + availability);
        cell.addEventListener('click', () => {
          if (input.value !== value) {
            input.value = value;
            input.dispatchEvent(new Event('change', { bubbles: true }));
          }
          closeCalendar();
        });
        cells.push(cell);
      }
      grid.replaceChildren(...cells);
    }

    async function showMonth(value) {
      monthRequest?.abort();
      monthRequest = new AbortController();
      const { signal } = monthRequest;
      month = value;
      const first = new Date(month + '-01');
      heading.textContent = monthFormat.format(first);
      previous.disabled = month <= firstMonth;
      next.disabled = month >= '9999-12';
      // Keep keyboard focus usable when the month navigation reaches its limit.
      if (document.activeElement === previous && previous.disabled) next.focus();
      if (document.activeElement === next && next.disabled) previous.focus();
      message.textContent = 'Checking availability…';
      grid.replaceChildren();

      const endpoint = new URL(window.location.href);
      endpoint.search = new URLSearchParams({ available_month: month });
      endpoint.hash = '';
      try {
        const response = await fetch(endpoint, { signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!response.ok) throw new Error('Calendar availability lookup failed');
        const results = await response.json();
        if (signal.aborted) return;
        if (!Array.isArray(results)) throw new Error('Unexpected calendar availability response');
        drawDays(first, new Set(results));
        message.textContent = results.length ? '' : 'No dates available this month.';
      } catch {
        if (signal.aborted) return;
        message.textContent = 'Could not check availability. Reopen the calendar to retry.';
      }
    }

    function moveMonth(offset) {
      const first = new Date(month + '-01');
      first.setUTCMonth(first.getUTCMonth() + offset);
      showMonth(first.toISOString().slice(0, 7));
    }

    function closeCalendar() {
      monthRequest?.abort();
      calendar.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    }

    toggle.addEventListener('click', () => {
      if (!calendar.hidden) {
        closeCalendar();
        return;
      }
      calendar.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      showMonth(input.value && input.value >= input.min ? input.value.slice(0, 7) : firstMonth);
    });
    previous.addEventListener('click', () => moveMonth(-1));
    next.addEventListener('click', () => moveMonth(1));
    form.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' || calendar.hidden) return;
      event.preventDefault();
      event.stopPropagation();
      closeCalendar();
    });
    input.addEventListener('change', updateLabel);
    updateLabel();
    input.hidden = true;
    toggle.hidden = false;
  }
})();
