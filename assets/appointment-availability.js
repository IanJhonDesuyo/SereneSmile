(() => {
  const form = document.querySelector('.appointments-form');
  if (!form) return;

  const date = form.elements.appointment_date;
  const service = form.elements.service_id;
  const startTime = form.elements.start_time;
  const patient = form.elements.patient_id;
  const intake = document.getElementById('patient-intake');
  const newPatient = document.getElementById('appointment-new-patient');
  const submit = form.querySelector('button[type="submit"]');
  const dentistsDate = document.getElementById('appointment-dentists-date');
  const dentistsMessage = document.getElementById('appointment-dentists-message');
  const dentistsList = document.getElementById('appointment-dentists-list');
  const timeStatus = document.getElementById('appointment-time-status');
  const dateFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeZone: 'UTC' });
  let request;
  let timeRequest;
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

  function resetTimes(state, message) {
    timeRequest?.abort();
    startTime.replaceChildren(new Option(message, ''));
    startTime.dataset.availability = state;
    startTime.disabled = true;
    submit.disabled = true;
    timeStatus.textContent = '';
  }

  async function loadTimes(preferredTime = '') {
    const dentist = dentistsList.querySelector('input:checked')?.value;
    if (!dentist || !service.value) {
      resetTimes('idle', 'Choose a dentist and service first');
      return;
    }

    resetTimes('loading', 'Checking available times…');
    timeRequest = new AbortController();
    const { signal } = timeRequest;
    const endpoint = new URL(window.location.href);
    endpoint.search = new URLSearchParams({ available_times: date.value, dentist_id: dentist, service_id: service.value });
    endpoint.hash = '';
    try {
      const response = await fetch(endpoint, { signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) throw new Error('Time availability lookup failed');
      const times = await response.json();
      if (signal.aborted) return;
      if (!Array.isArray(times)) throw new Error('Unexpected time availability response');
      if (!times.length) {
        resetTimes('empty', 'No available times');
        timeStatus.textContent = 'Choose another dentist, service, or date.';
        return;
      }
      startTime.replaceChildren(new Option('Select an available time', ''));
      for (const { value, label } of times) {
        startTime.add(new Option(label, value, false, value === preferredTime));
      }
      startTime.dataset.availability = 'ready';
      startTime.disabled = false;
      submit.disabled = !startTime.value;
    } catch {
      if (signal.aborted) return;
      resetTimes('error', 'Could not load available times');
      timeStatus.textContent = 'Select the date again to retry.';
    }
  }

  function reset(state, message) {
    dentistsList.dataset.availability = state;
    resetTimes('idle', 'Choose a dentist and service first');
    dentistsList.replaceChildren();
    dentistsMessage.textContent = message;
  }

  dentistsList.addEventListener('change', () => loadTimes());
  service.addEventListener('change', () => loadTimes());
  startTime.addEventListener('change', () => { submit.disabled = !startTime.value; });

  async function loadDentists(preferredDentist = '', preferredTime = '') {
    request?.abort();
    const hasDate = date.value && date.validity.valid;
    dentistsDate.textContent = hasDate ? dateFormat.format(new Date(date.value)) : '';
    if (!hasDate) {
      reset('idle', 'Choose a date to see available dentists.');
      return;
    }

    request = new AbortController();
    const { signal } = request;
    reset('loading', 'Checking availability…');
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
        reset('empty', 'No dentists are available on this date.');
        return;
      }

      const choices = available.map(({ id, name }) => {
        const item = document.createElement('li');
        const label = document.createElement('label');
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'dentist_id';
        radio.value = String(id);
        radio.checked = radio.value === preferredDentist;
        radio.required = true;
        const displayName = document.createElement('span');
        displayName.textContent = `Dr. ${name}`;
        label.append(radio, displayName);
        item.append(label);
        return item;
      });
      dentistsList.replaceChildren(...choices);
      dentistsList.dataset.availability = 'ready';
      dentistsMessage.textContent = 'Select a dentist below.';
      loadTimes(preferredTime);
    } catch {
      if (signal.aborted) return;
      reset('error', 'Could not load dentists. Try selecting the date again.');
    }
  }

  date.addEventListener('change', () => loadDentists());
  loadDentists(dentistsList.dataset.selected, startTime.dataset.selected);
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
    const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const dayButtons = new Map();
    let month;
    let monthRequest;

    function updateLabel() {
      label.textContent = input.value ? dateFormat.format(new Date(input.value)) : 'Choose a date';
      toggle.setAttribute('aria-label', 'Appointment date: ' + label.textContent);
      for (const [value, button] of dayButtons) {
        button.setAttribute('aria-pressed', String(input.value === value));
      }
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
          } else {
            loadDentists(dentistsList.querySelector('input:checked')?.value, startTime.value);
          }
        });
        dayButtons.set(value, cell);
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
      dayButtons.clear();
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
    if (input.value && input.validity.valid) toggle.click();
  }
})();
