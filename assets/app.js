document.querySelector('.menu')?.addEventListener('click',()=>document.body.classList.toggle('nav-open'));
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm))e.preventDefault()}));
document.querySelectorAll('[data-password-toggle]').forEach(btn=>btn.addEventListener('click',()=>{const input=document.getElementById(btn.dataset.passwordToggle);const reveal=input.type==='password';const start=input.selectionStart;input.type=reveal?'text':'password';btn.textContent=reveal?'Hide':'Show';btn.setAttribute('aria-pressed',String(reveal));input.focus({preventScroll:true});if(start!==null)input.setSelectionRange(start,start);if(reveal){const end=input.value.length;input.setSelectionRange(end,end);input.classList.remove('password-text-reveal');void input.offsetWidth;input.classList.add('password-text-reveal');window.setTimeout(()=>input.classList.remove('password-text-reveal'),260)}}));
document.querySelectorAll('.alert').forEach(el=>setTimeout(()=>el.classList.add('fade'),5000));

const registerPassword = document.querySelector('#register-password');
const confirmPasswordField = document.querySelector('#confirm-password-field');
if (registerPassword && confirmPasswordField) {
  const confirmationInput = confirmPasswordField.querySelector('input');
  const confirmationToggle = confirmPasswordField.querySelector('[data-password-toggle]');
  const mismatchMessage = confirmPasswordField.querySelector('#password-mismatch');
  let mismatchHideTimer;
  const syncConfirmation = (forceHide = false) => {
    const shouldShow = !forceHide && registerPassword.value.trim().length > 0;
    confirmPasswordField.classList.toggle('is-visible', shouldShow);
    confirmPasswordField.setAttribute('aria-hidden', String(!shouldShow));
    confirmPasswordField.inert = !shouldShow;
    confirmationInput.tabIndex = shouldShow ? 0 : -1;
    confirmationToggle.tabIndex = shouldShow ? 0 : -1;
    confirmationInput.required = shouldShow;
    if (!shouldShow && document.activeElement === confirmationInput) registerPassword.focus();
  };
  registerPassword.addEventListener('blur', () => syncConfirmation());
  const syncPasswordMatch = () => {
    const mismatch = confirmationInput.value.length > 0 && confirmationInput.value !== registerPassword.value;
    window.clearTimeout(mismatchHideTimer);
    if (mismatch) {
      mismatchMessage.hidden = false;
      requestAnimationFrame(() => mismatchMessage.classList.add('is-visible'));
    } else if (mismatchMessage.classList.contains('is-visible')) {
      mismatchMessage.classList.remove('is-visible');
      mismatchHideTimer = window.setTimeout(() => { mismatchMessage.hidden = true; }, 220);
    } else {
      mismatchMessage.hidden = true;
    }
    confirmationInput.setAttribute('aria-invalid', String(mismatch));
  };
  registerPassword.addEventListener('input', syncPasswordMatch);
  confirmationInput.addEventListener('input', syncPasswordMatch);
  registerPassword.addEventListener('input', () => {
    if (!registerPassword.value.trim()) syncConfirmation(true);
  });
  syncConfirmation();
}

document.querySelectorAll('.landing-page a[href^="#"]').forEach(link=>link.addEventListener('click',event=>{
  const id=link.getAttribute('href');
  const target=id&&document.querySelector(id);
  if(!target)return;
  event.preventDefault();
  target.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
  history.replaceState(null,'',id);
}));

const revealItems = document.querySelectorAll('.care-section .section-heading, .care-intro, .care-list article, .team-photo-wrap, .team-copy, .visit-section > div');
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  const revealObserver = new IntersectionObserver(entries => entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('revealed');
      revealObserver.unobserve(entry.target);
    }
  }), { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
  revealItems.forEach((item, index) => {
    item.dataset.reveal = '';
    if (item.matches('.care-list article')) item.style.transitionDelay = `${Array.from(item.parentElement.children).indexOf(item) * 90}ms`;
    revealObserver.observe(item);
  });
}
