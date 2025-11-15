// ===============================
// LUMINA Navbar Toggle Script
// ===============================

document.addEventListener("DOMContentLoaded", () => {
  const toggleBtn = document.getElementById("toggleBtn");
  const nav = document.getElementById("luminaNav");
  let navVisible = false;

  // Toggle navigation
  toggleBtn.addEventListener("click", () => {
    navVisible = !navVisible;

    if (navVisible) {
      nav.classList.remove("nav-hidden");
      toggleBtn.classList.add("active");
      toggleBtn.innerHTML = '<span class="hamburger"></span>';
    } else {
      nav.classList.add("nav-hidden");
      toggleBtn.classList.remove("active");
      toggleBtn.innerHTML = '<span class="hamburger"></span>';
    }
  });

  // Close nav when clicking outside
  document.addEventListener("click", (e) => {
    if (navVisible && !nav.contains(e.target) && !toggleBtn.contains(e.target)) {
      navVisible = false;
      nav.classList.add("nav-hidden");
      toggleBtn.classList.remove("active");
    }
  });

  // Smooth scroll for nav links
  const navLinks = document.querySelectorAll('.lumina-nav a');
  navLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = link.getAttribute('href');
      const targetSection = document.querySelector(targetId);

      if (targetSection) {
        targetSection.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });

        // Close nav after clicking link
        navVisible = false;
        nav.classList.add("nav-hidden");
        toggleBtn.classList.remove("active");
      }
    });
  });

  // Add active state based on scroll position
  window.addEventListener('scroll', () => {
    let current = '';
    const sections = document.querySelectorAll('section[id]');

    sections.forEach(section => {
      const sectionTop = section.offsetTop;
      const sectionHeight = section.clientHeight;

      if (scrollY >= (sectionTop - 200)) {
        current = section.getAttribute('id');
      }
    });

    navLinks.forEach(link => {
      link.classList.remove('active');
      if (link.getAttribute('href') === `#${current}`) {
        link.classList.add('active');
      }
    });
  });
});

// ===============================
// Scroll animation for Stats section
// ===============================
document.addEventListener("DOMContentLoaded", () => {
  const statsSection = document.querySelector(".stats");

  if (!statsSection) return;

  const observer = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          statsSection.classList.add("show");
          observer.unobserve(statsSection);
        }
      });
    },
    { threshold: 0.2 }
  );

  observer.observe(statsSection);
});

// ===============================
// Scroll animation for About section
// ===============================
document.addEventListener("DOMContentLoaded", () => {
  const aboutSection = document.querySelector(".about-section");
  if (!aboutSection) return;

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        aboutSection.classList.add("show");
        observer.unobserve(aboutSection);
      }
    });
  }, { threshold: 0.2 });

  observer.observe(aboutSection);
});

// ===============================
// Campus → Department → Course Cascade
// ===============================
document.addEventListener("DOMContentLoaded", () => {
  const campusSelect = document.getElementById("campus");
  const deptSelect   = document.getElementById("department");
  const courseSelect = document.getElementById("course");

  // Only run if elements exist (for register modal)
  if (!campusSelect || !deptSelect || !courseSelect) return;

  let academicData = [];

  // Fetch data from API
  fetch("api/get_academics.php", { cache: "no-cache" })
    .then(res => {
      if (!res.ok) throw new Error("HTTP " + res.status);
      return res.json();
    })
    .then(data => {
      if (data.error) throw new Error(data.message);
      academicData = data;
      fillCampus();
    })
    .catch(err => {
      console.error("Cannot load academic data:", err);
    });

  /** Helper: Populate a <select> with options */
  function fillSelect(select, arr, placeholder) {
    select.innerHTML = `<option value="">${placeholder}</option>`;
    arr.forEach(i => {
      const o = document.createElement("option");
      o.value = i.value;
      o.textContent = i.label;
      select.appendChild(o);
    });
    select.disabled = arr.length === 0;
  }

  /** Populate campus dropdown */
  function fillCampus() {
    const campuses = academicData.map(c => ({
      value: c.campus_id,
      label: c.campus_name
    }));
    fillSelect(campusSelect, campuses, "Select Campus");
    fillSelect(deptSelect, [], "Select Department");
    fillSelect(courseSelect, [], "Select Course");
  }

  /* Campus → Departments */
  campusSelect.addEventListener("change", () => {
    const campus = academicData.find(c => c.campus_id == campusSelect.value);
    if (campus && Array.isArray(campus.departments)) {
      const depts = campus.departments.map(d => ({
        value: d.department_id,
        label: d.department_name
      }));
      fillSelect(deptSelect, depts, "Select Department");
    } else {
      fillSelect(deptSelect, [], "Select Department");
    }
    fillSelect(courseSelect, [], "Select Course");
  });

  /* Department → Courses */
  deptSelect.addEventListener("change", () => {
    const campus = academicData.find(c => c.campus_id == campusSelect.value);
    const dept   = campus
      ? campus.departments.find(d => d.department_id == deptSelect.value)
      : null;

    if (dept && Array.isArray(dept.courses)) {
      const courses = dept.courses.map(cs => ({
        value: cs.course_id,
        label: cs.course_name
      }));
      fillSelect(courseSelect, courses, "Select Course");
    } else {
      fillSelect(courseSelect, [], "Select Course");
    }
  });
});