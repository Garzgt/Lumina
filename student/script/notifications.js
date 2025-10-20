// student/script/notifications.js
console.log('student notifications.js loaded');

document.querySelectorAll('.notif-mark-read').forEach(btn => {
  btn.addEventListener('click', function() {
    const notifId = this.getAttribute('data-id');
    fetch('../api/notifications/notification_crud.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=mark_read&id=' + encodeURIComponent(notifId)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        const item = this.closest('.notif-item');
        item.classList.remove('notif-new');
        const msg = item.querySelector('.notif-message');
        msg.classList.remove('text-maroon', 'fw-semibold');
        msg.classList.add('text-secondary');
        this.remove();
        const badge = item.querySelector('.badge.bg-maroon');
        if (badge) badge.remove();
      }
    });
  });
});