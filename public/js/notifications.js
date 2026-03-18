$(document).ready(function() {
    // Load notifications setiap kali dropdown dibuka
    $('#notifBtn').on('click', function() {
        loadNotifications();
    });

    // Load notifications pertama kali
    loadNotifications();

    // Auto refresh setiap 30 detik
    setInterval(loadNotifications, 30000);

    // Tandai semua sudah dibaca
    $('#markAllRead').on('click', function() {
        $.ajax({
            url: '/notifications/read-all',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                loadNotifications();
            },
            error: function(xhr) {
                console.error('Error marking all as read:', xhr);
            }
        });
    });
});

function loadNotifications() {
    $.ajax({
        url: '/notifications',
        type: 'GET',
        success: function(response) {
            // Update badge count
            const unreadCount = response.unread_count || 0;
            if (unreadCount > 0) {
                $('#notifCount').text(unreadCount).show();
            } else {
                $('#notifCount').hide();
            }

            // Render notifications
            const notifList = $('#notifList');
            notifList.empty();

            if (response.notifications && response.notifications.length > 0) {
                response.notifications.forEach(function(notif) {
                    const item = createNotificationItem(notif);
                    notifList.append(item);
                });
            } else {
                notifList.html('<span class="dropdown-item-text text-center text-muted">Tidak ada notifikasi</span>');
            }
        },
        error: function(xhr) {
            console.error('Error loading notifications:', xhr);
            $('#notifList').html('<span class="dropdown-item-text text-center text-danger">Gagal memuat notifikasi</span>');
        }
    });
}

function createNotificationItem(notif) {
    const bgClass = notif.is_read ? '' : 'bg-light';
    const typeIcon = getTypeIcon(notif.type);
    const typeColor = getTypeColor(notif.type);
    
    const item = $('<a>', {
        href: notif.link || '#',
        class: `dropdown-item ${bgClass}`,
        style: 'border-bottom:1px solid #eee;padding:10px 16px;'
    });

    item.html(`
        <div class="d-flex">
            <div class="mr-2">
                <i class="bi ${typeIcon}" style="color:${typeColor};font-size:18px;"></i>
            </div>
            <div class="flex-grow-1">
                <div class="font-weight-bold" style="font-size:13px;">${escapeHtml(notif.title)}</div>
                <div class="text-muted small">${escapeHtml(notif.message)}</div>
                <div class="text-muted" style="font-size:11px;margin-top:4px;">${formatDate(notif.created_at)}</div>
            </div>
        </div>
    `);

    // Mark as read on click
    item.on('click', function(e) {
        if (!notif.is_read) {
            markAsRead(notif.id);
        }
    });

    return item;
}

function markAsRead(notifId) {
    $.ajax({
        url: `/notifications/${notifId}/read`,
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function() {
            loadNotifications();
        }
    });
}

function getTypeIcon(type) {
    switch(type) {
        case 'success': return 'bi-check-circle-fill';
        case 'danger': return 'bi-x-circle-fill';
        case 'warning': return 'bi-exclamation-triangle-fill';
        case 'info': return 'bi-info-circle-fill';
        default: return 'bi-bell-fill';
    }
}

function getTypeColor(type) {
    switch(type) {
        case 'success': return '#28a745';
        case 'danger': return '#dc3545';
        case 'warning': return '#ffc107';
        case 'info': return '#17a2b8';
        default: return '#6c757d';
    }
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'Baru saja';
    if (diffMins < 60) return `${diffMins} menit yang lalu`;
    if (diffHours < 24) return `${diffHours} jam yang lalu`;
    if (diffDays < 7) return `${diffDays} hari yang lalu`;
    
    return date.toLocaleDateString('id-ID', { 
        day: 'numeric', 
        month: 'short', 
        year: 'numeric' 
    });
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
