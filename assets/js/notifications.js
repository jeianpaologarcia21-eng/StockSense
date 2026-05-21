document.addEventListener('DOMContentLoaded', function () {
    let allNotifications = [];
    let currentFilter = 'all';
    let knownNotifIds = new Set();
    let isFirstLoad = true;

    const notifBtnDesktop = document.getElementById('desktopNotifBtn');
    const notifBtnMobile = document.getElementById('mobileNotifBtn');
    const notifIconDesktop = document.querySelector('#desktopNotifBtn .notif-icon');
    
    // Check if UI elements exist
    if (!notifBtnDesktop && !notifBtnMobile) return;

    // Filter clicks
    document.querySelectorAll('.notif-filter').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation(); // Prevent dropdown from closing
            document.querySelectorAll('.notif-filter').forEach(b => {
                b.classList.remove('active', 'bg-secondary', 'text-white');
                b.classList.add('bg-light', 'text-dark');
            });
            this.classList.remove('bg-light', 'text-dark');
            this.classList.add('active', 'bg-secondary', 'text-white');
            currentFilter = this.getAttribute('data-filter');
            renderNotifications();
        });
    });

    // Mark all read
    document.querySelectorAll('.mark-all-read').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            markAsRead('all');
        });
    });

    function fetchNotifications() {
        fetch('api/notifications.php?action=fetch')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    processNewNotifications(data.notifications);
                    allNotifications = data.notifications;
                    updateBadgeCount();
                    renderNotifications();
                    isFirstLoad = false;
                }
            })
            .catch(error => console.error('Error fetching notifications:', error));
    }

    function processNewNotifications(notifications) {
        if (isFirstLoad) {
            notifications.forEach(n => knownNotifIds.add(n.id));
            return;
        }

        let hasNew = false;
        notifications.forEach(n => {
            if (!knownNotifIds.has(n.id)) {
                knownNotifIds.add(n.id);
                hasNew = true;
                // Show toast for critical items
                if (['out_of_stock', 'expired'].includes(n.type)) {
                    showToast(n);
                }
            }
        });

        if (hasNew) {
            if (notifIconDesktop) {
                notifIconDesktop.classList.add('bell-ring');
                setTimeout(() => notifIconDesktop.classList.remove('bell-ring'), 1000);
            }
            // Optional: Play sound
            // new Audio('assets/audio/ding.mp3').play().catch(e => {});
        }
    }

    function updateBadgeCount() {
        const count = allNotifications.length;
        document.querySelectorAll('.notif-badge').forEach(badge => {
            badge.textContent = count > 99 ? '99+' : count;
            if (count > 0) {
                badge.classList.remove('d-none');
            } else {
                badge.classList.add('d-none');
            }
        });
    }

    function renderNotifications() {
        const lists = document.querySelectorAll('.notification-list');
        
        let filtered = allNotifications;
        if (currentFilter === 'critical') {
            filtered = allNotifications.filter(n => ['out_of_stock', 'expired'].includes(n.type));
        } else if (currentFilter === 'low_stock') {
            filtered = allNotifications.filter(n => n.type === 'low_stock');
        } else if (currentFilter === 'expiring') {
            filtered = allNotifications.filter(n => ['expiring_7', 'expiring_30'].includes(n.type));
        } else if (currentFilter === 'expired') {
            filtered = allNotifications.filter(n => n.type === 'expired');
        }

        lists.forEach(list => {
            list.innerHTML = '';
            if (filtered.length === 0) {
                list.innerHTML = `
                    <div class="text-center p-4 text-muted no-notifs">
                        <i class="fas fa-check-circle fs-3 mb-2 text-success" style="opacity: 0.5"></i>
                        <p class="m-0 small">You're all caught up!</p>
                    </div>
                `;
                return;
            }

            filtered.forEach(n => {
                let icon = '';
                let iconClass = '';
                
                if (n.type === 'out_of_stock') { icon = 'fa-times-circle'; iconClass = 'notif-icon-critical'; }
                else if (n.type === 'expired') { icon = 'fa-skull-crossbones'; iconClass = 'notif-icon-critical'; }
                else if (n.type === 'low_stock') { icon = 'fa-arrow-down'; iconClass = 'notif-icon-warning'; }
                else { icon = 'fa-clock'; iconClass = 'notif-icon-warning'; }

                const item = document.createElement('div');
                item.className = 'notif-item unread';
                item.innerHTML = `
                    <div class="notif-icon-circle ${iconClass}">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h6 class="m-0 fw-bold" style="font-size: 0.85rem;">${escapeHtml(n.product_name)}</h6>
                            <small class="text-muted" style="font-size: 0.7rem;">${timeAgo(n.created_at)}</small>
                        </div>
                        <p class="m-0 text-muted" style="font-size: 0.8rem; line-height: 1.3;">${escapeHtml(n.message)}</p>
                        <div class="mt-2 text-end">
                            <button class="btn btn-sm btn-link text-primary p-0 text-decoration-none mark-read-btn" data-id="${n.id}" style="font-size: 0.75rem;">Mark as read</button>
                        </div>
                    </div>
                `;
                
                // Clicking the notification body takes you to alerts page and closes dropdown
                item.addEventListener('click', function() {
                    window.location.href = 'alerts.php';
                });

                // Add click event for individual mark as read
                item.querySelector('.mark-read-btn').addEventListener('click', function(e) {
                    e.stopPropagation(); // Prevents the item click event from triggering
                    markAsRead(n.id);
                });

                list.appendChild(item);
            });
        });
    }

    function markAsRead(id) {
        const formData = new URLSearchParams();
        formData.append('action', 'mark_read');
        formData.append('id', id);

        fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData.toString()
        }).then(() => {
            if (id === 'all') {
                allNotifications = [];
            } else {
                allNotifications = allNotifications.filter(n => n.id != id);
            }
            updateBadgeCount();
            renderNotifications();
        }).catch(err => console.error(err));
    }

    function showToast(notif) {
        let bgClass = ['out_of_stock', 'expired'].includes(notif.type) ? 'bg-danger text-white' : 'bg-warning text-dark';
        
        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center border-0 ${bgClass}`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <strong>New Alert:</strong> ${escapeHtml(notif.message)}
                </div>
                <button type="button" class="btn-close ${bgClass.includes('text-white') ? 'btn-close-white' : ''} me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        
        document.querySelector('.toast-container').appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { autohide: true, delay: 5000 });
        toast.show();
        
        toastEl.addEventListener('hidden.bs.toast', () => {
            toastEl.remove();
        });
    }

    // Utility: time ago formatter
    function timeAgo(dateString) {
        const date = new Date(dateString.replace(' ', 'T'));
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        if (seconds < 60) return 'Just now';
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return minutes + 'm ago';
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return hours + 'h ago';
        return Math.floor(hours / 24) + 'd ago';
    }

    // Utility: HTML escaper
    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }

    // Initial fetch and start polling
    fetchNotifications();
    setInterval(fetchNotifications, 15000); // Poll every 15 seconds
});
