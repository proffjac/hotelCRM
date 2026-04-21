/**
 * Notifications Plugin
 *
 * This plugin provides real-time notification functionality
 * using Laravel Echo and the NewNotification event.
 */

import HotelCRMEcho from '../echo';

/**
 * Notification Manager
 */
class NotificationManager {
    constructor() {
        this.notifications = [];
        this.maxNotifications = 50;
        this.isSubscribed = false;
        this.userId = null;
    }

    /**
     * Initialize notifications for a user
     */
    init(userId) {
        this.userId = userId;
        
        // Subscribe to user's notification channel
        HotelCRMEcho.subscribeToNotifications(userId);
        this.isSubscribed = true;
        
        // Listen for new notifications
        HotelCRMEcho.on('notification.new', (data) => {
            this.addNotification(data);
        });
        
        // Load existing notifications from server
        this.loadNotifications();
        
        return this;
    }

    /**
     * Load notifications from server
     */
    async loadNotifications() {
        try {
            const response = await fetch('/api/notifications', {
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
            });
            
            if (response.ok) {
                const data = await response.json();
                this.notifications = data.data || [];
                this.updateUI();
            }
        } catch (error) {
            console.error('Failed to load notifications:', error);
        }
    }

    /**
     * Add a new notification
     */
    addNotification(data) {
        const notification = {
            id: data.id || Date.now(),
            type: data.type || 'info',
            title: data.title || 'Уведомление',
            message: data.message || '',
            data: data.data || {},
            read: false,
            created_at: data.timestamp || new Date().toISOString(),
        };
        
        this.notifications.unshift(notification);
        
        // Trim notifications to max
        if (this.notifications.length > this.maxNotifications) {
            this.notifications = this.notifications.slice(0, this.maxNotifications);
        }
        
        this.updateUI();
        this.emit('notification.added', notification);
        
        return notification;
    }

    /**
     * Mark notification as read
     */
    markAsRead(notificationId) {
        const notification = this.notifications.find(n => n.id === notificationId);
        if (notification) {
            notification.read = true;
            this.updateUI();
            this.emit('notification.read', notification);
            
            // Optionally mark as read on server
            this.markAsReadOnServer(notificationId);
        }
        
        return this;
    }

    /**
     * Mark notification as read on server
     */
    async markAsReadOnServer(notificationId) {
        try {
            await fetch(`/api/notifications/${notificationId}/read`, {
                method: 'PUT',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
            });
        } catch (error) {
            console.error('Failed to mark notification as read:', error);
        }
    }

    /**
     * Mark all notifications as read
     */
    markAllAsRead() {
        this.notifications.forEach(n => n.read = true);
        this.updateUI();
        this.emit('notification.all-read');
        
        return this;
    }

    /**
     * Delete notification
     */
    deleteNotification(notificationId) {
        this.notifications = this.notifications.filter(n => n.id !== notificationId);
        this.updateUI();
        this.emit('notification.deleted', { id: notificationId });
        
        return this;
    }

    /**
     * Get unread count
     */
    getUnreadCount() {
        return this.notifications.filter(n => !n.read).length;
    }

    /**
     * Update UI elements
     */
    updateUI() {
        // Update notification bell count
        const bell = document.querySelector('[data-notification-bell]');
        if (bell) {
            const countEl = bell.querySelector('[data-notification-count]');
            const unreadCount = this.getUnreadCount();
            
            if (countEl) {
                countEl.textContent = unreadCount;
                countEl.style.display = unreadCount > 0 ? 'flex' : 'none';
            }
        }
        
        // Update dropdown list
        const dropdown = document.querySelector('[data-notification-dropdown]');
        if (dropdown) {
            dropdown.innerHTML = this.renderDropdownList();
        }
        
        return this;
    }

    /**
     * Render dropdown list HTML
     */
    renderDropdownList() {
        if (this.notifications.length === 0) {
            return '<div class="notification-empty">Нет уведомлений</div>';
        }
        
        return this.notifications.map(notification => `
            <div class="notification-item ${notification.read ? 'read' : 'unread'}" 
                 data-notification-id="${notification.id}">
                <div class="notification-icon notification-icon-${notification.type}">
                    ${this.getNotificationIcon(notification.type)}
                </div>
                <div class="notification-content">
                    <div class="notification-title">${notification.title}</div>
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time">${this.formatTime(notification.created_at)}</div>
                </div>
                <div class="notification-actions">
                    ${!notification.read ? '<button class="mark-read" title="Отметить как прочитанное">✓</button>' : ''}
                    <button class="delete" title="Удалить">×</button>
                </div>
            </div>
        `).join('');
    }

    /**
     * Get notification icon for type
     */
    getNotificationIcon(type) {
        const icons = {
            info: 'ℹ️',
            success: '✅',
            warning: '⚠️',
            error: '❌',
            booking: '📋',
            room: '🚪',
            guest: '👤',
            payment: '💰',
        };
        return icons[type] || icons.info;
    }

    /**
     * Format time ago
     */
    formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return 'только что';
        if (diff < 3600) return `${Math.floor(diff / 60)} мин. назад`;
        if (diff < 86400) return `${Math.floor(diff / 3600)} ч. назад`;
        if (diff < 604800) return `${Math.floor(diff / 86400)} дн. назад`;
        
        return date.toLocaleDateString('ru-RU');
    }

    /**
     * Register event listener
     */
    on(event, callback) {
        if (!this.listeners) this.listeners = {};
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(callback);
        return this;
    }

    /**
     * Emit event
     */
    emit(event, data) {
        if (this.listeners && this.listeners[event]) {
            this.listeners[event].forEach(cb => cb(data));
        }
        return this;
    }

    /**
     * Cleanup
     */
    destroy() {
        if (this.isSubscribed && this.userId) {
            HotelCRMEcho.unsubscribeFromNotifications(this.userId);
            this.isSubscribed = false;
        }
        this.notifications = [];
        this.listeners = {};
    }
}

// Export singleton instance
window.NotificationManager = new NotificationManager();

export default window.NotificationManager;