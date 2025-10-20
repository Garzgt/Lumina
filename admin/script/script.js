const sidebar   = document.getElementById('sidebarMenu');
const toggleBtn = document.getElementById('sidebarToggle');
const overlay   = document.getElementById('sidebarOverlay');
const main      = document.querySelector('.main-content');
const headerSidebarToggle = document.getElementById('headerSidebarToggle');

/* Close all dropdowns */
function closeAllDropdowns() {
  const openDropdowns = sidebar.querySelectorAll('.collapse.show');
  openDropdowns.forEach(dropdown => {
    const bsCollapse = bootstrap.Collapse.getInstance(dropdown);
    if (bsCollapse) {
      bsCollapse.hide();
    } else {
      dropdown.classList.remove('show');
    }
  });
}

/* Update scroll shadow indicators */
function updateScrollShadows() {
  const scrollTop = sidebar.scrollTop;
  const scrollHeight = sidebar.scrollHeight;
  const clientHeight = sidebar.clientHeight;
  const scrollBottom = scrollHeight - scrollTop - clientHeight;

  if (scrollTop > 20) {
    sidebar.classList.add('has-scroll-top');
  } else {
    sidebar.classList.remove('has-scroll-top');
  }

  if (scrollBottom > 20) {
    sidebar.classList.add('has-scroll-bottom');
  } else {
    sidebar.classList.remove('has-scroll-bottom');
  }
}

/* Scroll to show dropdown and ensure content below is visible */
function scrollToShowDropdown(dropdownToggle, dropdownContent) {
  if (!dropdownToggle) return;
  
  setTimeout(() => {
    // Get all necessary measurements
    const toggleRect = dropdownToggle.getBoundingClientRect();
    const sidebarRect = sidebar.getBoundingClientRect();
    const dropdownHeight = dropdownContent ? dropdownContent.scrollHeight : 0;
    
    // Calculate position relative to sidebar scroll
    const toggleOffsetTop = dropdownToggle.offsetTop;
    const currentScrollTop = sidebar.scrollTop;
    const sidebarHeight = sidebar.clientHeight;
    
    // Total space needed: toggle + dropdown content + buffer for items below
    const spaceNeeded = dropdownHeight + 200; // 200px buffer for items below
    const togglePosition = toggleOffsetTop - currentScrollTop;
    const bottomOfContent = togglePosition + spaceNeeded;
    
    // Check if we need to scroll
    if (bottomOfContent > sidebarHeight) {
      // Calculate new scroll position
      // We want the toggle to be visible at the top with some margin
      const newScrollTop = toggleOffsetTop - 80; // 80px from top
      
      sidebar.scrollTo({
        top: Math.max(0, newScrollTop),
        behavior: 'smooth'
      });
    } else if (togglePosition < 0) {
      // Toggle is above viewport
      sidebar.scrollTo({
        top: toggleOffsetTop - 80,
        behavior: 'smooth'
      });
    }
    
    // Update shadows after scroll completes
    setTimeout(updateScrollShadows, 450);
  }, 100);
}

/* Open sidebar (for mobile and desktop) */
function openSidebar() {
  const isMobile = window.innerWidth < 992;
  
  if (isMobile) {
    sidebar.classList.remove('hide');
    overlay.classList.add('show');
    if (toggleBtn) toggleBtn.classList.add('active');
    if (headerSidebarToggle) headerSidebarToggle.classList.add('active');
  } else {
    sidebar.classList.remove('collapsed');
    if (toggleBtn) toggleBtn.classList.remove('active');
    if (headerSidebarToggle) headerSidebarToggle.classList.remove('active');
    main.style.marginLeft = '250px';
  }
  
  setTimeout(updateScrollShadows, 100);
}

/* Initial setup */
function setInitialState() {
  if (window.innerWidth < 992) {
    sidebar.classList.add('hide');
    sidebar.classList.remove('collapsed');
    main.style.marginLeft = '0';
    overlay.classList.remove('show');
    closeAllDropdowns();
  } else {
    sidebar.classList.remove('hide');
    sidebar.classList.remove('collapsed');
    main.style.marginLeft = '250px';
    overlay.classList.remove('show');
  }
  updateScrollShadows();
}

setInitialState();

/* Toggle behavior */
if (toggleBtn) {
  toggleBtn.addEventListener('click', () => {
    const isMobile = window.innerWidth < 992;

    if (isMobile) {
      const willHide = !sidebar.classList.contains('hide');
      
      sidebar.classList.toggle('hide');
      overlay.classList.toggle('show');
      toggleBtn.classList.toggle('active');
      if (headerSidebarToggle) headerSidebarToggle.classList.toggle('active');
      
      if (willHide) {
        closeAllDropdowns();
      } else {
        updateScrollShadows();
      }
    } else {
      const collapsed = sidebar.classList.toggle('collapsed');
      toggleBtn.classList.toggle('active', collapsed);
      main.style.marginLeft = collapsed ? '70px' : '250px';
      
      if (collapsed) {
        closeAllDropdowns();
      } else {
        updateScrollShadows();
      }
    }
  });
}

/* Header toggle button for mobile */
if (headerSidebarToggle) {
  headerSidebarToggle.addEventListener('click', () => {
    if (toggleBtn) toggleBtn.click();
  });
}

/* Overlay click closes sidebar on mobile */
overlay.addEventListener('click', () => {
  sidebar.classList.add('hide');
  overlay.classList.remove('show');
  if (toggleBtn) toggleBtn.classList.remove('active');
  if (headerSidebarToggle) headerSidebarToggle.classList.remove('active');
  closeAllDropdowns();
});

/* Respond to window resize */
window.addEventListener('resize', () => {
  setInitialState();
});

/* Update scroll shadows on scroll */
sidebar.addEventListener('scroll', updateScrollShadows);

/* Smart dropdown behavior */
const dropdownToggles = sidebar.querySelectorAll('[data-bs-toggle="collapse"]');

dropdownToggles.forEach(toggle => {
  toggle.addEventListener('click', (e) => {
    const isHidden = sidebar.classList.contains('hide');
    const isCollapsed = sidebar.classList.contains('collapsed');
    
    if (isHidden || isCollapsed) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      
      const targetId = toggle.getAttribute('href');
      const targetCollapse = document.querySelector(targetId);
      
      openSidebar();
      
      setTimeout(() => {
        if (targetCollapse) {
          let bsCollapse = bootstrap.Collapse.getInstance(targetCollapse);
          
          if (!bsCollapse) {
            bsCollapse = new bootstrap.Collapse(targetCollapse, {
              toggle: false
            });
          }
          
          bsCollapse.show();
          
          // Scroll after dropdown fully opens
          setTimeout(() => {
            scrollToShowDropdown(toggle, targetCollapse);
          }, 400);
        }
      }, 350);
      
      return false;
    }
  });
  
  // Handle when dropdowns are opened/closed normally
  const targetId = toggle.getAttribute('href');
  const targetCollapse = document.querySelector(targetId);
  
  if (targetCollapse) {
    // When dropdown is shown
    targetCollapse.addEventListener('shown.bs.collapse', () => {
      scrollToShowDropdown(toggle, targetCollapse);
    });
    
    // When dropdown is hidden
    targetCollapse.addEventListener('hidden.bs.collapse', () => {
      updateScrollShadows();
    });
  }
});

// Initial shadow check
setTimeout(updateScrollShadows, 100);


