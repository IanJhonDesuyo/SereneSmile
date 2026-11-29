document.querySelectorAll('[data-password-toggle]').forEach(btn=>btn.addEventListener('click',()=>{const input=document.getElementById(btn.dataset.passwordToggle);const reveal=input.type==='password';const start=input.selectionStart;input.type=reveal?'text':'password';btn.textContent=reveal?'Hide':'Show';btn.setAttribute('aria-pressed',String(reveal));input.focus({preventScroll:true});if(start!==null)input.setSelectionRange(start,start);if(reveal){const end=input.value.length;input.setSelectionRange(end,end);input.classList.remove('password-text-reveal');void input.offsetWidth;input.classList.add('password-text-reveal');window.setTimeout(()=>input.classList.remove('password-text-reveal'),260)}}));
document.querySelectorAll('.alert').forEach(el=>setTimeout(()=>el.classList.add('fade'),5000));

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
