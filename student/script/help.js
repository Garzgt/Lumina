// student/script/help.js
console.log('student help.js loaded');

// FAQ Accordion functionality
document.querySelectorAll('.stud-help-faq-question').forEach(question => {
  question.addEventListener('click', function() {
    const faqItem = this.closest('.stud-help-faq-item');
    const isActive = faqItem.classList.contains('active');
    
    // Close all other FAQ items
    document.querySelectorAll('.stud-help-faq-item').forEach(item => {
      item.classList.remove('active');
    });
    
    // Toggle current item
    if (!isActive) {
      faqItem.classList.add('active');
    }
  });
});