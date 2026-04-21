<template>
    <div 
        class="room-status-indicator" 
        :class="[`status-${normalizedStatus}`, { 'interactive': interactive }]"
        :title="tooltipText"
        @click="handleClick"
    >
        <div class="status-indicator">
            <span class="status-icon">
                <svg v-if="normalizedStatus === 'available'" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <svg v-else-if="normalizedStatus === 'occupied'" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                </svg>
                <svg v-else-if="normalizedStatus === 'maintenance'" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                </svg>
                <svg v-else-if="normalizedStatus === 'cleaning'" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M12 2v4"></path>
                    <path d="M12 18v4"></path>
                    <path d="M4.93 4.93l2.83 2.83"></path>
                    <path d="M16.24 16.24l2.83 2.83"></path>
                    <path d="M2 12h4"></path>
                    <path d="M18 12h4"></path>
                    <path d="M4.93 19.07l2.83-2.83"></path>
                    <path d="M16.24 7.76l2.83-2.83"></path>
                </svg>
                <svg v-else-if="normalizedStatus === 'reserved'" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </span>
            <span v-if="showLabel" class="status-label">{{ displayLabel }}</span>
        </div>

        <div v-if="showOccupants && occupants.length > 0" class="occupants">
            <span 
                v-for="occupant in displayOccupants" 
                :key="occupant.id"
                class="occupant-avatar"
                :title="occupant.name"
            >
                <img v-if="occupant.avatar" :src="occupant.avatar" :alt="occupant.name" />
                <span v-else>{{ getInitials(occupant.name) }}</span>
            </span>
            <span v-if="remainingOccupants > 0" class="occupants-more">
                +{{ remainingOccupants }}
            </span>
        </div>

        <div v-if="showTooltip" class="status-tooltip">
            <div class="tooltip-content">
                <div class="tooltip-header">
                    <strong>{{ roomNumber }}</strong>
                    <span class="tooltip-status">{{ displayLabel }}</span>
                </div>
                <div v-if="currentGuest" class="tooltip-guest">
                    Гость: {{ currentGuest.name }}
                </div>
                <div v-if="currentBooking" class="tooltip-booking">
                    Бронирование: #{{ currentBooking.confirmation_code }}
                </div>
                <div v-if="currentStaff" class="tooltip-staff">
                    Ответственный: {{ currentStaff.name }}
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import HotelCRMEcho from '../echo';

export default {
    name: 'RoomStatusIndicator',

    props: {
        roomId: {
            type: [Number, String],
            required: true,
        },
        roomNumber: {
            type: String,
            default: '',
        },
        status: {
            type: String,
            required: true,
        },
        showLabel: {
            type: Boolean,
            default: false,
        },
        showOccupants: {
            type: Boolean,
            default: false,
        },
        showTooltip: {
            type: Boolean,
            default: true,
        },
        interactive: {
            type: Boolean,
            default: true,
        },
        maxOccupants: {
            type: Number,
            default: 3,
        },
        enableRealtime: {
            type: Boolean,
            default: true,
        },
    },

    data() {
        return {
            currentStatus: this.status,
            occupants: [],
            currentGuest: null,
            currentBooking: null,
            currentStaff: null,
            isSubscribed: false,
        };
    },

    computed: {
        normalizedStatus() {
            return (this.currentStatus || '').toLowerCase().replace(/[^a-z0-9_]/g, '_');
        },
        displayLabel() {
            return this.labels[this.currentStatus] || this.currentStatus;
        },
        displayOccupants() {
            return this.occupants.slice(0, this.maxOccupants);
        },
        remainingOccupants() {
            return Math.max(0, this.occupants.length - this.maxOccupants);
        },
        tooltipText() {
            return `${this.roomNumber || 'Номер'}: ${this.displayLabel}`;
        },
        labels() {
            return {
                'available': 'Доступен',
                'occupied': 'Занят',
                'maintenance': 'На обслуживании',
                'cleaning': 'Уборка',
                'reserved': 'Зарезервирован',
                'out_of_order': 'Не работает',
            };
        },
    },

    watch: {
        status(newStatus) {
            if (newStatus !== this.currentStatus) {
                this.handleStatusChange(newStatus);
            }
        },
        roomId(newId, oldId) {
            if (newId && newId !== oldId && this.enableRealtime) {
                this.unsubscribeFromRoom(oldId);
                this.subscribeToRoom(newId);
            }
        },
    },

    mounted() {
        if (this.enableRealtime && this.roomId) {
            this.subscribeToRoom(this.roomId);
        }
    },

    beforeUnmount() {
        if (this.roomId) {
            this.unsubscribeFromRoom(this.roomId);
        }
    },

    methods: {
        handleStatusChange(newStatus) {
            this.currentStatus = newStatus;
            this.$emit('status-changed', newStatus);
        },

        subscribeToRoom(roomId) {
            if (this.isSubscribed) return;

            HotelCRMEcho.subscribeToRoom(roomId);
            this.isSubscribed = true;

            // Listen for room status changes
            HotelCRMEcho.on('room.status.changed', (data) => {
                if (data.room_id == roomId) {
                    this.handleStatusChange(data.new_status);
                }
            });

            // Listen for guest check-in
            HotelCRMEcho.on('guest.checked.in', (data) => {
                if (data.room?.id == roomId) {
                    this.currentGuest = data.guest;
                    this.currentBooking = data;
                    this.$emit('guest-checked-in', data);
                }
            });

            // Listen for guest check-out
            HotelCRMEcho.on('guest.checked.out', (data) => {
                if (data.room?.id == roomId) {
                    this.currentGuest = null;
                    this.currentBooking = null;
                    this.$emit('guest-checked-out', data);
                }
            });

            // Listen for presence updates
            HotelCRMEcho.on('room.here', (data) => {
                if (data.roomId == roomId) {
                    this.occupants = data.users || [];
                }
            });

            HotelCRMEcho.on('room.joining', (data) => {
                if (data.roomId == roomId) {
                    this.occupants.push(data.user);
                }
            });

            HotelCRMEcho.on('room.leaving', (data) => {
                if (data.roomId == roomId) {
                    this.occupants = this.occupants.filter(u => u.id !== data.user.id);
                }
            });
        },

        unsubscribeFromRoom(roomId) {
            if (!this.isSubscribed) return;

            HotelCRMEcho.unsubscribeFromRoom(roomId);
            this.isSubscribed = false;
            this.occupants = [];
        },

        handleClick() {
            if (this.interactive) {
                this.$emit('click', {
                    roomId: this.roomId,
                    status: this.currentStatus,
                });
            }
        },

        getInitials(name) {
            if (!name) return '?';
            return name
                .split(' ')
                .map(n => n[0])
                .join('')
                .toUpperCase()
                .slice(0, 2);
        },
    },
};
</script>

<style scoped>
.room-status-indicator {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #f3f4f6;
    transition: all 0.2s;
}

.room-status-indicator.interactive {
    cursor: pointer;
}

.room-status-indicator.interactive:hover {
    background: #e5e7eb;
}

.status-indicator {
    display: flex;
    align-items: center;
    gap: 6px;
}

.status-icon {
    display: flex;
    align-items: center;
    justify-content: center;
}

.status-icon svg {
    width: 16px;
    height: 16px;
}

.status-label {
    font-size: 13px;
    font-weight: 500;
}

/* Status Colors */
.status-available {
    background: #d1fae5;
    color: #065f46;
}

.status-occupied {
    background: #dbeafe;
    color: #1e40af;
}

.status-maintenance {
    background: #fee2e2;
    color: #991b1b;
}

.status-cleaning {
    background: #fef3c7;
    color: #92400e;
}

.status-reserved {
    background: #e0e7ff;
    color: #3730a3;
}

.status-out_of_order {
    background: #f3f4f6;
    color: #6b7280;
}

/* Occupants */
.occupants {
    display: flex;
    align-items: center;
    margin-left: 4px;
}

.occupant-avatar {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #e5e7eb;
    border: 2px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 600;
    color: #6b7280;
    margin-left: -8px;
}

.occupant-avatar:first-child {
    margin-left: 0;
}

.occupant-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.occupants-more {
    font-size: 11px;
    color: #6b7280;
    margin-left: 4px;
}

/* Tooltip */
.status-tooltip {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    margin-bottom: 8px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.2s;
    z-index: 100;
}

.room-status-indicator:hover .status-tooltip {
    opacity: 1;
    visibility: visible;
}

.tooltip-content {
    background: #1f2937;
    color: white;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.tooltip-header {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 6px;
}

.tooltip-status {
    color: #9ca3af;
}

.tooltip-guest,
.tooltip-booking,
.tooltip-staff {
    color: #d1d5db;
    margin-top: 2px;
}

/* Arrow */
.status-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border: 6px solid transparent;
    border-top-color: #1f2937;
}
</style>