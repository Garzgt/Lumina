function attachNotificationEventListeners() {
  // Mark as read
  document.querySelectorAll('.mark-read-btn').forEach(btn => {
    btn.onclick = function() {
      const li = btn.closest('.notification-item');
      const notifId = li.dataset.id;

      fetch('../api/notifications/notification_crud.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=mark_read&id=${notifId}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          li.classList.remove('unread');
          li.classList.add('read');
          btn.remove(); // Remove the mark as read button
        }
      });
    };
  });

  // Delete notification
  document.querySelectorAll('.delete-notif-btn').forEach(btn => {
    btn.onclick = function() {
      const li = btn.closest('.notification-item');
      const notifId = li.dataset.id;

      Swal.fire({
        title: 'Delete this notification?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#A50000',
        confirmButtonText: 'Yes, delete'
      }).then(result => {
        if (result.isConfirmed) {
          fetch('../api/notifications/notification_crud.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete&id=${notifId}`
          })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              li.remove();
            }
          });
        }
      });
    };
  });
}

// Attach listeners on initial load
attachNotificationEventListeners();

// If you load notifications.php via AJAX, call attachNotificationEventListeners() after inserting the HTML!