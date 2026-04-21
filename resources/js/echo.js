/**
 * Echo Initialization
 *
 * This file sets up Laravel Echo listeners for real-time events
 * in the Hotel CRM application.
 */

import './bootstrap';

/**
 * Echo Channels and Events Configuration
 */
class HotelCRMEcho {
    constructor() {
        this.channels = {
            bookings: null,
            rooms: null,
            notifications: null,
            privateBooking: null,
            presenceRoom: null,
            presenceStaff: null,
        };
        this.listeners = {};
    }

    /**
     * Initialize all public channels
     */
    initPublicChannels() {
        // Bookings public channel
        this.channels.bookings = window.Echo.channel('bookings');
        
        // Rooms public channel
        this.channels.rooms = window.Echo.channel('rooms');
        
        return this;
    }

    /**
     * Initialize bookings channel with listeners
     */
    initBookingsChannel() {
        if (!this.channels.bookings) {
            this.channels.bookings = window.Echo.channel('bookings');
        }

        this.channels.bookings
            .listen('BookingCreated', (data) => {
                this.emit('booking.created', data);
                this.showToast('Новое бронирование', `Бронирование #${data.booking?.confirmation_code} создано`, 'info');
            })
            .listen('BookingStatusChanged', (data) => {
                this.emit('booking.status.changed', data);
                this.showToast('Статус бронирования изменен', `Бронирование #${data.booking?.confirmation_code}: ${data.old_status} → ${data.new_status}`, 'info');
            });

        return this;
    }

    /**
     * Initialize rooms channel with listeners
     */
    initRoomsChannel() {
        if (!this.channels.rooms) {
            this.channels.rooms = window.Echo.channel('rooms');
        }

        this.channels.rooms
            .listen('RoomStatusChanged', (data) => {
                this.emit('room.status.changed', data);
                this.showToast('Статус номера изменен', `Номер ${data.room?.room_number}: ${data.old_status} → ${data.new_status}`, 'info');
            });

        return this;
    }

    /**
     * Subscribe to a specific booking private channel
     */
    subscribeToBooking(bookingId) {
        const channelName = `private-booking.${bookingId}`;
        
        this.channels.privateBooking = window.Echo.private(channelName);
        
        this.channels.privateBooking
            .listen('BookingStatusChanged', (data) => {
                this.emit('booking.status.changed', data);
            })
            .listen('GuestCheckedIn', (data) => {
                this.emit('guest.checked.in', data);
                this.showToast('Заезд гостя', `Гость ${data.guest?.name} заехал в номер ${data.room?.room_number}`, 'success');
            })
            .listen('GuestCheckedOut', (data) => {
                this.emit('guest.checked.out', data);
                this.showToast('Выезд гостя', `Гость ${data.guest?.name} выехал из номера ${data.room?.room_number}`, 'info');
            });

        return this;
    }

    /**
     * Unsubscribe from booking channel
     */
    unsubscribeFromBooking(bookingId) {
        const channelName = `private-booking.${bookingId}`;
        window.Echo.leave(channelName);
        this.channels.privateBooking = null;
        
        return this;
    }

    /**
     * Subscribe to a room presence channel
     */
    subscribeToRoom(roomId) {
        const channelName = `presence-room.${roomId}`;
        
        this.channels.presenceRoom = window.Echo.join(channelName)
            .here((users) => {
                this.emit('room.here', { roomId, users });
            })
            .joining((user) => {
                this.emit('room.joining', { roomId, user });
            })
            .leaving((user) => {
                this.emit('room.leaving', { roomId, user });
            });

        // Listen for room status changes
        this.channels.presenceRoom
            .listen('RoomStatusChanged', (data) => {
                this.emit('room.status.changed', data);
            })
            .listen('GuestCheckedIn', (data) => {
                this.emit('guest.checked.in', data);
            })
            .listen('GuestCheckedOut', (data) => {
                this.emit('guest.checked.out', data);
            });

        return this;
    }

    /**
     * Unsubscribe from room presence channel
     */
    unsubscribeFromRoom(roomId) {
        const channelName = `presence-room.${roomId}`;
        window.Echo.leave(channelName);
        this.channels.presenceRoom = null;
        
        return this;
    }

    /**
     * Subscribe to staff presence channel
     */
    subscribeToStaff() {
        this.channels.presenceStaff = window.Echo.join('presence-staff')
            .here((users) => {
                this.emit('staff.here', { users });
            })
            .joining((user) => {
                this.emit('staff.joining', { user });
            })
            .leaving((user) => {
                this.emit('staff.leaving', { user });
            });

        return this;
    }

    /**
     * Subscribe to notifications channel for a specific user
     */
    subscribeToNotifications(userId) {
        const channelName = `private-notifications.${userId}`;
        
        this.channels.notifications = window.Echo.private(channelName);
        
        this.channels.notifications
            .listen('NotificationNew', (data) => {
                this.emit('notification.new', data);
                this.showToast(data.title || 'Уведомление', data.message, data.type || 'info');
                this.incrementNotificationCount();
            });

        return this;
    }

    /**
     * Unsubscribe from notifications channel
     */
    unsubscribeFromNotifications(userId) {
        const channelName = `private-notifications.${userId}`;
        window.Echo.leave(channelName);
        this.channels.notifications = null;
        
        return this;
    }

    /**
     * Register event listener
     */
    on(event, callback) {
        if (!this.listeners[event]) {
            this.listeners[event] = [];
        }
        this.listeners[event].push(callback);
        
        return this;
    }

    /**
     * Remove event listener
     */
    off(event, callback) {
        if (this.listeners[event]) {
            this.listeners[event] = this.listeners[event].filter(cb => cb !== callback);
        }
        
        return this;
    }

    /**
     * Emit event to registered listeners
     */
    emit(event, data) {
        if (this.listeners[event]) {
            this.listeners[event].forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    console.error(`Error in echo listener for ${event}:`, error);
                }
            });
        }
        
        // Also dispatch as DOM event for non-Vue components
        window.dispatchEvent(new CustomEvent(`echo:${event}`, { detail: data }));
        
        return this;
    }

    /**
     * Show toast notification
     */
    showToast(title, message, type = 'info') {
        // Dispatch custom event for toast system
        window.dispatchEvent(new CustomEvent('hotel-toast', {
            detail: { title, message, type }
        }));
        
        return this;
    }

    /**
     * Increment notification count
     */
    incrementNotificationCount() {
        const bell = document.querySelector('[data-notification-bell]');
        if (bell) {
            const countEl = bell.querySelector('[data-notification-count]');
            if (countEl) {
                const currentCount = parseInt(countEl.textContent) || 0;
                countEl.textContent = currentCount + 1;
                countEl.style.display = 'flex';
            }
        }
        
        return this;
    }

    /**
     * Disconnect and cleanup
     */
    disconnect() {
        Object.keys(this.channels).forEach(key => {
            if (this.channels[key]) {
                window.Echo.leave(this.channels[key].name);
                this.channels[key] = null;
            }
        });
        this.listeners = {};
        
        return this;
    }
}

// Create and export singleton instance
window.HotelCRMEcho = new HotelCRMEcho();

export default window.HotelCRMEcho;