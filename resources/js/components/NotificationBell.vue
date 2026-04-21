<template>
    <div class="notification-bell" :class="{ 'has-unread': unreadCount > 0 }">
        <button 
            @click="toggleDropdown" 
            class="bell-button"
            :class="{ 'active': isOpen }"
            aria-label="Уведомления"
        >
            <svg class="bell-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span v-if="unreadCount > 0" class="notification-badge">
                {{ displayCount }}
            </span>
        </button>

        <transition name="dropdown">
            <div v-if="isOpen" class="notification-dropdown">
                <div class="dropdown-header">
                    <h3>Уведомления</h3>
                    <button 
                        v-if="unreadCount > 0" 
                        @click="markAllAsRead"
                        class="mark-all-btn"
                    >
                        Отметить все прочитанными
                    </button>
                </div>

                <div class="dropdown-body" ref="dropdownBody">
                    <div v-if="notifications.length === 0" class="empty-state">
                        <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <p>Нет уведомлений</p>
                    </div>

                    <div 
                        v-for="notification in notifications" 
                        :key="notification.id"
                        class="notification-item"
                        :class="{ 'unread': !notification.read }"
                        @click="handleNotificationClick(notification)"
                    >
                        <div class="notification-icon" :class="`type-${notification.type}`">
                            <span v-html="getIcon(notification.type)"></span>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">{{ notification.title }}</div>
                            <div class="notification-message">{{ notification.message }}</div>
                            <div class="notification-time">{{ formatTime(notification.created_at) }}</div>
                        </div>
                        <div class="notification-actions">
                            <button 
                                v-if="!notification.read" 
                                @click.stop="markAsRead(notification.id)"
                                class="action-btn mark-read"
                                title="Отметить как прочитанное"
                            >
                                ✓
                            </button>
                            <button 
                                @click.stop="deleteNotification(notification.id)"
                                class="action-btn delete"
                                title="Удалить"
                            >
                                ×
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="notifications.length > 0" class="dropdown-footer">
                    <button @click="viewAll" class="view-all-btn">
                        Показать все уведомления
                    </button>
                </div>
            </div>
        </transition>
    </div>
</template>

<script>
import HotelCRMEcho from '../echo';

export default {
    name: 'NotificationBell',

    props: {
        userId: {
            type: [Number, String],
            required: true,
        },
        maxDisplay: {
            type: Number,
            default: 99,
        },
    },

    data() {
        return {
            notifications: [],
            isOpen: false,
            echoInitialized: false,
        };
    },

    computed: {
        unreadCount() {
            return this.notifications.filter(n => !n.read).length;
        },
        displayCount() {
            return this.unreadCount > this.maxDisplay 
                ? `${this.maxDisplay}+` 
                : this.unreadCount;
        },
    },

    mounted() {
        this.initEcho();
        this.loadNotifications();
        this.setupClickOutside();
    },

    beforeUnmount() {
        this.cleanup();
    },

    methods: {
        initEcho() {
            if (this.echoInitialized) return;

            // Subscribe to notifications channel
            HotelCRMEcho.subscribeToNotifications(this.userId);
            this.echoInitialized = true;

            // Listen for new notifications
            HotelCRMEcho.on('notification.new', (data) => {
                this.addNotification(data);
            });
        },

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
                }
            } catch (error) {
                console.error('Failed to load notifications:', error);
            }
        },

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
            
            // Play sound if available
            this.playNotificationSound();
        },

        async markAsRead(notificationId) {
            const notification = this.notifications.find(n => n.id === notificationId);
            if (notification) {
                notification.read = true;
                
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
                    console.error('Failed to mark as read:', error);
                }
            }
        },

        async markAllAsRead() {
            this.notifications.forEach(n => n.read = true);
            
            try {
                await fetch('/api/notifications/read-all', {
                    method: 'PUT',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                });
            } catch (error) {
                console.error('Failed to mark all as read:', error);
            }
        },

        async deleteNotification(notificationId) {
            this.notifications = this.notifications.filter(n => n.id !== notificationId);
            
            try {
                await fetch(`/api/notifications/${notificationId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                });
            } catch (error) {
                console.error('Failed to delete notification:', error);
            }
        },

        handleNotificationClick(notification) {
            if (!notification.read) {
                this.markAsRead(notification.id);
            }
            
            // Emit event for navigation or action
            this.$emit('notification-click', notification);
            
            // Navigate to related page if data contains URL
            if (notification.data?.url) {
                window.location.href = notification.data.url;
            }
        },

        toggleDropdown() {
            this.isOpen = !this.isOpen;
        },

        viewAll() {
            this.$emit('view-all');
            this.isOpen = false;
        },

        getIcon(type) {
            const icons = {
                info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>',
                success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
                warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
                error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
                booking: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
                room: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>',
                guest: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>',
                payment: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>',
            };
            return icons[type] || icons.info;
        },

        formatTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);

            if (diff < 60) return 'только что';
            if (diff < 3600) return `${Math.floor(diff / 60)} мин. назад`;
            if (diff < 86400) return `${Math.floor(diff / 3600)} ч. назад`;
            if (diff < 604800) return `${Math.floor(diff / 86400)} дн. назад`;

            return date.toLocaleDateString('ru-RU');
        },

        playNotificationSound() {
            // Could implement notification sound here
        },

        setupClickOutside() {
            document.addEventListener('click', this.handleClickOutside);
        },

        handleClickOutside(event) {
            const bell = this.$el;
            if (!bell.contains(event.target)) {
                this.isOpen = false;
            }
        },

        cleanup() {
            document.removeEventListener('click', this.handleClickOutside);
            if (this.echoInitialized) {
                HotelCRMEcho.unsubscribeFromNotifications(this.userId);
            }
        },
    },
};
</script>

<style scoped>
.notification-bell {
    position: relative;
    display: inline-block;
}

.bell-button {
    position: relative;
    background: none;
    border: none;
    padding: 8px;
    cursor: pointer;
    color: #6b7280;
    border-radius: 8px;
    transition: all 0.2s;
}

.bell-button:hover,
.bell-button.active {
    background: #f3f4f6;
    color: #374151;
}

.bell-icon {
    width: 24px;
    height: 24px;
}

.notification-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    min-width: 18px;
    height: 18px;
    background: #ef4444;
    color: white;
    font-size: 11px;
    font-weight: 600;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
}

.notification-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 8px;
    width: 380px;
    max-height: 480px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    overflow: hidden;
    z-index: 1000;
}

.dropdown-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px;
    border-bottom: 1px solid #e5e7eb;
}

.dropdown-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #111827;
}

.mark-all-btn {
    background: none;
    border: none;
    color: #3b82f6;
    font-size: 13px;
    cursor: pointer;
}

.mark-all-btn:hover {
    text-decoration: underline;
}

.dropdown-body {
    max-height: 360px;
    overflow-y: auto;
}

.empty-state {
    padding: 48px 16px;
    text-align: center;
    color: #9ca3af;
}

.empty-icon {
    width: 48px;
    height: 48px;
    margin-bottom: 12px;
    opacity: 0.5;
}

.notification-item {
    display: flex;
    gap: 12px;
    padding: 12px 16px;
    cursor: pointer;
    transition: background 0.15s;
    border-bottom: 1px solid #f3f4f6;
}

.notification-item:hover {
    background: #f9fafb;
}

.notification-item.unread {
    background: #eff6ff;
}

.notification-item.unread:hover {
    background: #dbeafe;
}

.notification-icon {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-icon svg {
    width: 18px;
    height: 18px;
}

.notification-icon.type-info { background: #dbeafe; color: #3b82f6; }
.notification-icon.type-success { background: #d1fae5; color: #10b981; }
.notification-icon.type-warning { background: #fef3c7; color: #f59e0b; }
.notification-icon.type-error { background: #fee2e2; color: #ef4444; }
.notification-icon.type-booking { background: #e0e7ff; color: #6366f1; }
.notification-icon.type-room { background: #fce7f3; color: #ec4899; }
.notification-icon.type-guest { background: #ccfbf1; color: #14b8a6; }
.notification-icon.type-payment { background: #d1fae5; color: #10b981; }

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-title {
    font-size: 14px;
    font-weight: 600;
    color: #111827;
    margin-bottom: 2px;
}

.notification-message {
    font-size: 13px;
    color: #6b7280;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.notification-time {
    font-size: 12px;
    color: #9ca3af;
    margin-top: 4px;
}

.notification-actions {
    display: flex;
    gap: 4px;
    opacity: 0;
    transition: opacity 0.15s;
}

.notification-item:hover .notification-actions {
    opacity: 1;
}

.action-btn {
    background: none;
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 4px;
    cursor: pointer;
    color: #9ca3af;
    display: flex;
    align-items: center;
    justify-content: center;
}

.action-btn:hover {
    background: #f3f4f6;
    color: #6b7280;
}

.action-btn.delete:hover {
    background: #fee2e2;
    color: #ef4444;
}

.dropdown-footer {
    padding: 12px 16px;
    border-top: 1px solid #e5e7eb;
    text-align: center;
}

.view-all-btn {
    background: none;
    border: none;
    color: #3b82f6;
    font-size: 14px;
    cursor: pointer;
}

.view-all-btn:hover {
    text-decoration: underline;
}

/* Dropdown transition */
.dropdown-enter-active,
.dropdown-leave-active {
    transition: all 0.2s ease;
}

.dropdown-enter-from,
.dropdown-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}
</style>