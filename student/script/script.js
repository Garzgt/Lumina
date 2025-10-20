/* ==========================================================
   LUMINA – STUDENT PORTAL SIDEBAR CONTROL
   (based on Admin's script.js, simplified)
   ========================================================== */

const sidebar   = document.getElementById('sidebarMenu');
const toggleBtn = document.getElementById('sidebarToggle');
const overlay   = document.getElementById('sidebarOverlay');
const main      = document.querySelector('.main-content');
const headerSidebarToggle = document.getElementById('headerSidebarToggle');

/* -------- Helpers -------- */
function closeAllDropdowns() {
  const openDropdowns = sidebar.querySelectorAll('.collapse.show');
  openDropdowns.forEach(dropdown => {
    const bsCollapse = bootstrap.Collapse.getInstance(dropdown);
    if (bsCollapse) bsCollapse.hide();
  });
}

function updateScrollShadows() {
  const top = sidebar.scrollTop;
  const bottom = sidebar.scrollHeight - top - sidebar.clientHeight;
  sidebar.classList.toggle('has-scroll-top', top > 20);
  sidebar.classList.toggle('has-scroll-bottom', bottom > 20);
}

/* -------- Layout state -------- */
function setInitialState() {
  if (window.innerWidth < 992) {
    sidebar.classList.add('hide');
    sidebar.classList.remove('collapsed');
    overlay.classList.remove('show');
    closeAllDropdowns();
    if (main) main.style.marginLeft = '0';
  } else {
    sidebar.classList.remove('hide');
    sidebar.classList.remove('collapsed');
    overlay.classList.remove('show');
    if (main) main.style.marginLeft = '250px';
  }
  updateScrollShadows();
}

setInitialState();

/* -------- Toggle inside sidebar -------- */
if (toggleBtn) {
  toggleBtn.addEventListener('click', () => {
    const isMobile = window.innerWidth < 992;
    if (isMobile) {
      const closing = !sidebar.classList.contains('hide');
      sidebar.classList.toggle('hide');
      overlay.classList.toggle('show');
      toggleBtn.classList.toggle('active');
      headerSidebarToggle?.classList.toggle('active');
      if (closing) closeAllDropdowns();
    } else {
      const collapsed = sidebar.classList.toggle('collapsed');
      toggleBtn.classList.toggle('active', collapsed);
      if (main) main.style.marginLeft = collapsed ? '70px' : '250px';
      if (collapsed) closeAllDropdowns();
    }
    updateScrollShadows();
  });
}

/* -------- Header hamburger (mobile) -------- */
if (headerSidebarToggle) {
  headerSidebarToggle.addEventListener('click', () => {
    toggleBtn?.click();
  });
}

/* -------- Overlay click -------- */
if (overlay) {
  overlay.addEventListener('click', () => {
    sidebar.classList.add('hide');
    overlay.classList.remove('show');
    toggleBtn?.classList.remove('active');
    headerSidebarToggle?.classList.remove('active');
    closeAllDropdowns();
  });
}

/* -------- Window resize -------- */
window.addEventListener('resize', setInitialState);

/* -------- Scroll shadows update -------- */
sidebar.addEventListener('scroll', updateScrollShadows);

/* -------- Dropdown auto behavior -------- */
sidebar.querySelectorAll('[data-bs-toggle="collapse"]').forEach(toggle => {
  const targetId = toggle.getAttribute('href');
  const target = document.querySelector(targetId);
  if (!target) return;

  // ensure visibility when opened
  target.addEventListener('shown.bs.collapse', () => updateScrollShadows());
  target.addEventListener('hidden.bs.collapse', () => updateScrollShadows());
});

/* Init */
setTimeout(updateScrollShadows, 100);