<template>
    <span 
        class="booking-status-badge" 
        :class="[`status-${normalizedStatus}`, { 'pulsing': isPulsing }]"
        :title="tooltipText"
    >
        <span class="status-dot"></span>
        <span v-if="showLabel" class="status-label">{{ displayLabel }}</span>
    </span>
</template>

<script>
import HotelCRMEcho from '../echo';

export default {
    name: 'BookingStatusBadge',

    props: {
        status: {
            type: String,
            required: true,
        },
        bookingId: {
            type: [Number, String],
            default: null,
        },
        showLabel: {
            type: Boolean,
            default: true,
        },
        enableRealtime: {
            type: Boolean,
            default: true,
        },
    },

    data() {
        return {
            currentStatus: this.status,
            isSubscribed: false,
            isPulsing: false,
        };
    },

    computed: {
        normalizedStatus() {
            return (this.currentStatus || '').toLowerCase().replace(/[^a-z0-9_]/g, '_');
        },
        displayLabel() {
            return this.labels[this.currentStatus] || this.currentStatus;
        },
        tooltipText() {
            const timestamps = this.getTooltipTimestamps();
            return timestamps ? `Статус: ${this.displayLabel}\n${timestamps}` : `Статус: ${this.displayLabel}`;
        },
        labels() {
            return {
                'pending': 'Ожидает',
                'confirmed': 'Подтверждено',
                'checked_in': 'Заселен',
                'checked_out': 'Выселен',
                'cancelled': 'Отменено',
                'no_show': 'Неявка',
                'completed': 'Завершено',
            };
        },
    },

    watch: {
        status(newStatus) {
            if (newStatus !== this.currentStatus) {
                this.handleStatusChange(newStatus);
            }
        },
        bookingId(newId, oldId) {
            if (newId && newId !== oldId && this.enableRealtime) {
                this.unsubscribeFromBooking(oldId);
                this.subscribeToBooking(newId);
            }
        },
    },

    mounted() {
        if (this.enableRealtime && this.bookingId) {
            this.subscribeToBooking(this.bookingId);
        }
    },

    beforeUnmount() {
        if (this.bookingId) {
            this.unsubscribeFromBooking(this.bookingId);
        }
    },

    methods: {
        handleStatusChange(newStatus) {
            this.isPulsing = true;
            this.currentStatus = newStatus;
            
            setTimeout(() => {
                this.isPulsing = false;
            }, 1000);
            
            this.$emit('status-changed', newStatus);
        },

        subscribeToBooking(bookingId) {
            if (this.isSubscribed) return;

            HotelCRMEcho.subscribeToBooking(bookingId);
            this.isSubscribed = true;

            HotelCRMEcho.on('booking.status.changed', (data) => {
                if (data.booking_id == bookingId) {
                    this.handleStatusChange(data.new_status);
                }
            });
        },

        unsubscribeFromBooking(bookingId) {
            if (!this.isSubscribed) return;

            HotelCRMEcho.unsubscribeFromBooking(bookingId);
            this.isSubscribed = false;
        },

        getTooltipTimestamps() {
            // Could add timestamp information here if available
            return '';
        },
    },
};
</script>

<style scoped>
.booking-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* Status Colors */
.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-pending .status-dot {
    background: #f59e0b;
}

.status-confirmed {
    background: #dbeafe;
    color: #1e40af;
}

.status-confirmed .status-dot {
    background: #3b82f6;
}

.status-checked_in,
.status-checked-in {
    background: #d1fae5;
    color: #065f46;
}

.status-checked_in .status-dot,
.status-checked-in .status-dot {
    background: #10b981;
}

.status-checked_out,
.status-checked-out {
    background: #e5e7eb;
    color: #374151;
}

.status-checked_out .status-dot,
.status-checked-out .status-dot {
    background: #6b7280;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.status-cancelled .status-dot {
    background: #ef4444;
}

.status-no_show,
.status-no-show {
    background: #f3f4f6;
    color: #6b7280;
}

.status-no_show .status-dot,
.status-no-show .status-dot {
    background: #9ca3af;
}

.status-completed {
    background: #d1fae5;
    color: #065f46;
}

.status-completed .status-dot {
    background: #10b981;
}

/* Pulsing animation for status changes */
.pulsing {
    animation: pulse 0.5s ease-in-out;
}

@keyframes pulse {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.05);
    }
    100% {
        transform: scale(1);
    }
}

/* Dot pulsing */
.status-dot.pulsing {
    animation: dot-pulse 0.5s ease-in-out;
}

@keyframes dot-pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}
</style>