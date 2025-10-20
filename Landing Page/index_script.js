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

// Scroll animation for Stats section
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

// Scroll animation for About section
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


const showPasswordCheckbox = document.getElementById('showPassword');
const passwordField = document.getElementById('passwordField');

if (showPasswordCheckbox && passwordField) {
  showPasswordCheckbox.addEventListener('change', () => {
    passwordField.type = showPasswordCheckbox.checked ? 'text' : 'password';
  });
}

document.addEventListener("DOMContentLoaded", function () {
  const loginForm = document.getElementById("loginForm");
  const errorDiv = document.getElementById("loginError");
  const showPasswordCheckbox = document.getElementById("showPassword");
  const passwordField = document.getElementById("passwordField");

  // Show/hide password toggle
  showPasswordCheckbox.addEventListener("change", function () {
    passwordField.type = this.checked ? "text" : "password";
  });

  loginForm.addEventListener("submit", function (e) {
    e.preventDefault(); // Prevent full page reload

    // Get form data
    const formData = new FormData(loginForm);

    // Clear previous errors
    errorDiv.classList.add("d-none");
    errorDiv.innerText = "";

    // Send login form via AJAX
  fetch("login.php", { method: "POST", body: formData })
.then(response => response.text())
.then(text => {
  console.log("RAW response:", text);
  const data = JSON.parse(text);
  if (data.success) {
    window.location.href = data.redirect;
  } else {
    errorDiv.classList.remove("d-none");
    errorDiv.textContent = data.message;
  }
})
.catch(err => {
  errorDiv.classList.remove("d-none");
  errorDiv.textContent = "An error occurred. Please try again.";
  console.error("Login Error:", err);
});
  });
});


document.addEventListener("DOMContentLoaded", () => {
  // Elements
  const showForgot = document.getElementById("showForgot");
  const loginForm = document.getElementById("loginForm");
  const forgotForm1 = document.getElementById("forgotFormStep1");
  const forgotForm2 = document.getElementById("forgotFormStep2");
  const forgotForm3 = document.getElementById("forgotFormStep3");

  // Step 1: Show forgot password form
  if (showForgot && loginForm && forgotForm1) {
    showForgot.addEventListener("click", (e) => {
      e.preventDefault();
      loginForm.classList.add("d-none");
      forgotForm1.classList.remove("d-none");
      forgotForm2.classList.add("d-none");
      forgotForm3.classList.add("d-none");
    });
  }

  // Step 2: Send verification code
  const forgotPasswordForm = document.getElementById("forgotPasswordForm");
  const error1 = document.getElementById("forgotStep1Error");


  if (forgotBackBtn && loginForm && forgotForm1) {
    forgotBackBtn.addEventListener("click", (e) => {
      e.preventDefault();
      forgotForm1.classList.add("d-none");
      forgotForm2.classList.add("d-none");
      forgotForm3.classList.add("d-none");
      loginForm.classList.remove("d-none");
    });
  }









  if (forgotPasswordForm) {
    forgotPasswordForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(forgotPasswordForm);

      fetch("forgot/send_verification.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            error1.classList.add("d-none");
            forgotForm1.classList.add("d-none");
            forgotForm2.classList.remove("d-none");
            // Optionally clear previous code/error
            document.querySelector("#verifyCodeForm input[name='verification_code']").value = "";
            document.getElementById("forgotStep2Error").classList.add("d-none");
          } else {
            error1.classList.remove("d-none");
            error1.innerText = data.message;
          }
        })
        .catch((error) => {
          error1.classList.remove("d-none");
          error1.innerText = "Something went wrong. Try again.";
          console.error("AJAX error (Verification failed):", error);
        });
    });
  }

  // Step 3: Verify code
  const verifyCodeForm = document.getElementById("verifyCodeForm");
  const error2 = document.getElementById("forgotStep2Error");
  if (verifyCodeForm) {
    verifyCodeForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(verifyCodeForm);

      fetch("forgot/verify_code.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            error2.classList.add("d-none");
            forgotForm2.classList.add("d-none");
            forgotForm3.classList.remove("d-none");
            // Optionally clear previous password/error
            document.querySelector("#resetPasswordForm input[name='new_password']").value = "";
            document.querySelector("#resetPasswordForm input[name='confirm_password']").value = "";
            document.getElementById("forgotStep3Error").classList.add("d-none");
            document.getElementById("resetSuccess").classList.add("d-none");
          } else {
            error2.classList.remove("d-none");
            error2.innerText = data.message;
          }
        })
        .catch((error) => {
          error2.classList.remove("d-none");
          error2.innerText = "Something went wrong. Try again.";
          console.error("AJAX error (Code verification):", error);
        });
    });
  }

  // Step 4: Reset password
  const resetPasswordForm = document.getElementById("resetPasswordForm");
  const error3 = document.getElementById("forgotStep3Error");
  const resetSuccess = document.getElementById("resetSuccess");
  if (resetPasswordForm) {
    resetPasswordForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(resetPasswordForm);

      fetch("forgot/reset_password.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            error3.classList.add("d-none");
            resetSuccess.classList.remove("d-none");
            resetSuccess.innerText = "Password reset successful! You may now log in.";
            // Optionally, redirect or reset forms after a delay
            setTimeout(() => {
              // Hide all forgot forms, show login
              forgotForm1.classList.add("d-none");
              forgotForm2.classList.add("d-none");
              forgotForm3.classList.add("d-none");
              loginForm.classList.remove("d-none");
              resetSuccess.classList.add("d-none");
            }, 2000);
          } else {
            error3.classList.remove("d-none");
            error3.innerText = data.message;
          }
        })
        .catch((error) => {
          error3.classList.remove("d-none");
          error3.innerText = "Something went wrong. Try again.";
          console.error("AJAX error (Reset password):", error);
        });
    });
  }
});





document.addEventListener("DOMContentLoaded", () => {
  const campusSelect = document.getElementById("campus");
  const deptSelect   = document.getElementById("department");
  const courseSelect = document.getElementById("course");

  let academicData = [];

  // === Fetch data from API (use full URL for mobile/desktop consistency) ===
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
      alert("Unable to load campus list.\n" + err);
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