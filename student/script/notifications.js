// student/script/notifications.js
console.log('student notifications.js loaded');

document.querySelectorAll('.notif-mark-read').forEach(btn => {
  btn.addEventListener('click', function() {
    const notifId = this.getAttribute('data-id');
    const button = this;
    
    fetch('../api/notifications/notification_crud.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=mark_read&id=' + encodeURIComponent(notifId)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        // Get the notification card
        const card = button.closest('.stud-notif-card');
        
        // 1. Change card state from unread to read
        card.classList.remove('stud-notif-unread');
        card.classList.add('stud-notif-read');
        
        // 2. Update card wrapper background
        const cardWrapper = card.querySelector('.stud-notif-card-wrapper');
        if (cardWrapper) {
          cardWrapper.style.background = '#fafafa';
          cardWrapper.style.borderColor = '#e8e8e8';
          cardWrapper.style.boxShadow = 'none';
        }
        
        // 3. Update timeline dot
        const timelineDot = card.querySelector('.stud-notif-timeline-dot');
        if (timelineDot) {
          timelineDot.style.borderColor = '#d0d0d0';
          timelineDot.style.background = 'white';
          timelineDot.style.boxShadow = 'none';
          timelineDot.style.animation = 'none';
        }
        
        // 4. Update icon box
        const iconBox = card.querySelector('.stud-notif-icon-box');
        if (iconBox) {
          iconBox.style.background = '#e0e0e0';
          iconBox.style.color = '#999';
          iconBox.style.boxShadow = 'none';
        }
        
        // 5. Update message styling
        const message = card.querySelector('.stud-notif-message');
        if (message) {
          message.style.fontWeight = '400';
          message.style.color = '#2c3e50';
        }
        
        // 6. Remove unread indicator
        const unreadIndicator = card.querySelector('.stud-notif-unread-indicator');
        if (unreadIndicator) {
          unreadIndicator.remove();
        }
        
        // 7. Replace button with "Read" label
        const footer = card.querySelector('.stud-notif-footer');
        if (footer && button) {
          button.outerHTML = `
            <span class="stud-notif-read-label">
              <i class="bi bi-check-all me-1"></i>Read
            </span>
          `;
        }
        
        // 8. Update header badge count
        updateUnreadCount();
        
        console.log('Notification marked as read in real-time');
      } else {
        console.error('Failed to mark as read:', data.message || 'Unknown error');
      }
    })
    .catch(err => {
      console.error('Error marking notification as read:', err);
    });
  });
});

// Function to update unread count in header
function updateUnreadCount() {
  const unreadCards = document.querySelectorAll('.stud-notif-unread');
  const count = unreadCards.length;
  
  // Update badge count
  const badgeCount = document.querySelector('.stud-notif-badge-count');
  const unreadLabel = document.querySelector('.stud-notif-unread-label');
  
  if (count === 0) {
    // No unread notifications
    if (badgeCount) {
      badgeCount.remove();
    }
    if (unreadLabel) {
      unreadLabel.closest('.stud-notif-header-right').remove();
    }
    
    // Stop bell animation
    const bellIcon = document.querySelector('.stud-notif-bell-icon');
    if (bellIcon) {
      bellIcon.style.animation = 'none';
    }
  } else {
    // Update count
    if (badgeCount) {
      badgeCount.textContent = count;
    }
    if (unreadLabel) {
      unreadLabel.innerHTML = `
        <i class="bi bi-circle-fill me-2"></i>
        ${count} Unread
      `;
    }
  }
}