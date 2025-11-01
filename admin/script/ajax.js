/* ==========================================================
   AJAX Loader for Admin Panel (LUMINA)
   ----------------------------------------------------------
   - Loads PHP pages into #main-content via fetch
   - Shows spinner while loading
   - Re‑executes inline <script> blocks
   - Fires "content-loaded" event
   ========================================================== */
document.addEventListener('DOMContentLoaded', () => {
  const mainContent = document.getElementById('main-content');
  if (!mainContent) return;

  async function loadContent(url) {
    mainContent.innerHTML =
      '<div class="text-center py-5"><div class="spinner-border text-maroon" role="status"></div></div>';

    try {
      const response = await fetch(url, { cache: 'no-cache' });
      if (!response.ok) throw new Error(`${url} → ${response.status} ${response.statusText}`);

      const html = await response.text();
      mainContent.innerHTML = html;

      // Re‑run inline scripts (example: dashboardData)
      mainContent.querySelectorAll('script').forEach((script) => {
        if (script.textContent) {
          try { eval(script.textContent); } catch (e) { console.error('Script eval error:', e); }
        }
      });

      // Signal content ready
      setTimeout(() => {
        // original event
        document.dispatchEvent(new CustomEvent('content-loaded', { detail: url }));

        // extra section‑specific event for AJAX‑loaded pages
        if (url.includes('submission.php'))
          document.dispatchEvent(new CustomEvent('submission-loaded'));
        if (url.includes('dashboard.php'))
          document.dispatchEvent(new CustomEvent('dashboard-loaded'));
        if (url.includes('achievers.php'))
          document.dispatchEvent(new CustomEvent('achievers-loaded'));
      }, 100);

    } catch (err) {
      console.error('⚠️ AJAX load error:', err);
      mainContent.innerHTML = `
        <div class="alert alert-danger m-3">
          ❌ Failed to load <strong>${url}</strong><br>${err.message}
        </div>`;
    }
  }

  // Load dashboard by default
  loadContent('dashboard.php');

  // Delegate .ajax-link clicks
  document.body.addEventListener('click', (e) => {
    const link = e.target.closest('.ajax-link');
    if (!link) return;
    e.preventDefault();
    const url = link.getAttribute('href');
    if (url) loadContent(url);
  });
});

/* ==========================================================
   Tooltip Handling for Collapsed Sidebar
   ========================================================== */
let sidebarTooltips = [];

function enableSidebarTooltips() {
  disableSidebarTooltips();
  document.querySelectorAll('.sidebar.collapsed .nav-link[title]').forEach((el) => {
    const tooltip = new bootstrap.Tooltip(el, {
      placement: 'right',
      trigger: 'hover',
      container: 'body'
    });
    sidebarTooltips.push(tooltip);
  });
}

function disableSidebarTooltips() {
  sidebarTooltips.forEach((t) => t.dispose());
  sidebarTooltips = [];
}

function updateSidebarTooltips() {
  const sidebar = document.querySelector('.sidebar');
  if (!sidebar) return;
  if (sidebar.classList.contains('collapsed')) enableSidebarTooltips();
  else disableSidebarTooltips();
}

document.addEventListener('DOMContentLoaded', updateSidebarTooltips);
document.addEventListener('sidebar-toggled', () => setTimeout(updateSidebarTooltips, 350));

/* ==========================================================
   Dynamic Script Loader for AJAX Pages
   ========================================================== */
document.addEventListener('content-loaded', function(e) {
  // UPLOAD (teacher)
  if (e.detail && e.detail.includes('upload.php')) {
    document.querySelectorAll('script[data-upload]').forEach(s => s.remove());
    const script = document.createElement('script');
    script.src = '../teacher/script/upload.js';
    script.setAttribute('data-upload', '1');
    document.body.appendChild(script);
  }

  // NOTIFICATIONS (auto-detect panel)
  if (e.detail && e.detail.includes('notifications.php')) {
    document.querySelectorAll('script[data-notifications]').forEach(s => s.remove());
    const script = document.createElement('script');
    if (window.location.pathname.includes('/student/')) {
      script.src = '../student/script/notifications.js';
    } else if (window.location.pathname.includes('/teacher/')) {
      script.src = '../teacher/script/notifications.js';
    }
    script.setAttribute('data-notifications', '1');
    document.body.appendChild(script);
  }

  // PROFILE (auto-detect panel)
  if (e.detail && e.detail.includes('profile.php')) {
    document.querySelectorAll('script[data-profile]').forEach(s => s.remove());
    const script = document.createElement('script');
    if (window.location.pathname.includes('/student/')) {
      script.src = '../student/script/profile.js';
    } else if (window.location.pathname.includes('/teacher/')) {
      script.src = '../teacher/script/profile.js';
    }
    script.setAttribute('data-profile', '1');
    document.body.appendChild(script);
  }


  if (e.detail && e.detail.includes('help.php')) {
    // Remove any old help.js script if present
    document.querySelectorAll('script[data-help]').forEach(s => s.remove());
    // Dynamically load help.js
    const script = document.createElement('script');
    script.src = '../student/script/help.js'; // or '../student/script/help.js' if needed
    script.setAttribute('data-help', '1');
    document.body.appendChild(script);
  }


 // GENERATE RANKINGS PAGE
  if (e.detail && e.detail.includes('generate.php')) {
    document.querySelectorAll('script[data-generate]').forEach(s => s.remove());
    const script = document.createElement('script');
    script.src = '../admin/script/generate.js';
    script.setAttribute('data-generate', '1');
    document.body.appendChild(script);
  }


   if (e.detail && e.detail.includes('top25.php')) {
    document.querySelectorAll('script[data-top25]').forEach(s => s.remove());
    const script = document.createElement('script');
    script.src = '../admin/script/top25.js';
    script.setAttribute('data-top25', '1');
    document.body.appendChild(script);
  }



  // CERTIFICATE MANAGEMENT PAGE
  if (e.detail && e.detail.includes('certificate.php')) {
    document.querySelectorAll('script[data-certificate]').forEach(s => s.remove());
    const script = document.createElement('script');
    script.src = '../admin/script/certificate.js';
    script.setAttribute('data-certificate', '1');
    document.body.appendChild(script);
  }




  // CERTIFICATE PAGE (auto-detect admin or student)
if (e.detail && e.detail.includes('certificate.php')) {
  document.querySelectorAll('script[data-certificate]').forEach(s => s.remove());
  const script = document.createElement('script');
  
  if (window.location.pathname.includes('/student/')) {
    script.src = '../student/script/certificate.js';
  } else if (window.location.pathname.includes('/admin/')) {
    script.src = '../admin/script/certificate.js';
  }
  
  script.setAttribute('data-certificate', '1');
  document.body.appendChild(script);
}




});