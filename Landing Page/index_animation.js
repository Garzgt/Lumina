// Scroll animation for How It Works section
document.addEventListener("DOMContentLoaded", () => {
  const howSection = document.querySelector(".howItWorks");

  if (!howSection) return;

  const observer = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          howSection.classList.add("show");
          observer.unobserve(howSection);
        }
      });
    },
    {
      threshold: 0.2 // triggers when ~20% of section is visible
    }
  );

  observer.observe(howSection);
});

// Scroll animation for Qualifications section
document.addEventListener("DOMContentLoaded", () => {
  const qualificationSection = document.querySelector(".qualification");

  if (!qualificationSection) return;

  const observer = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          qualificationSection.classList.add("show");
          observer.unobserve(qualificationSection);
        }
      });
    },
    { threshold: 0.2 } // triggers when 20% of section is visible
  );

  observer.observe(qualificationSection);
});

// Scroll animation for Intro Section
document.addEventListener("DOMContentLoaded", () => {
  const introSection = document.querySelector(".intro");

  if (!introSection) return;

  const observer = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          introSection.classList.add("show");
          observer.unobserve(introSection);
        }
      });
    },
    { threshold: 0.2 } // when 20% of section enters view
  );

  observer.observe(introSection);
});