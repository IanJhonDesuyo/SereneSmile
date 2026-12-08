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
      const response = await fetch(endpoint, { signal, headers: { Accept: 'application/json' } });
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

  date.addEventListener('change', () => loadDentists(dentist.value));
  loadDentists(dentist.dataset.selected);
})();
