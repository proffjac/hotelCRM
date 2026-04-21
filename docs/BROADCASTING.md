# Real-time Broadcasting Documentation

## Overview

Hotel CRM uses Laravel Broadcasting with Reverb (or Pusher as alternative) for real-time WebSocket communications.

## Architecture

```
┌─────────────────┐     ┌─────────────────┐     ┌─────────────────┐
│   Frontend      │────▶│   Laravel       │────▶│   Reverb         │
│   (Vue.js)      │◀────│   Backend       │◀────│   WebSocket      │
│                 │     │                 │     │   Server         │
└─────────────────┘     └─────────────────┘     └─────────────────┘
        │                                               │
        │              ┌─────────────────┐              │
        └─────────────▶│   Redis         │◀─────────────┘
                       │   (Pub/Sub)     │
                       └─────────────────┘
```

## Configuration

### Environment Variables

Add to your `.env` file:

```env
BROADCAST_DRIVER=reverb
REVERB_APP_ID=hotel-crm
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=ws
```

### Docker Setup

Start the Reverb server:

```bash
docker-compose up -d reverb
```

## Channels

### Public Channels

- `bookings` - All booking events
- `rooms` - All room status updates
- `rooms.floor.{floor}` - Floor-specific room updates

### Private Channels

- `booking.{id}` - Specific booking updates (authorized)
- `notifications.{userId}` - User-specific notifications

### Presence Channels

- `room.{id}` - Room occupancy and status (with user tracking)
- `staff` - Staff activity and presence

## Events

### Booking Events

- `BookingStatusChanged` - Booking status update
- `NewBookingCreated` - New booking created
- `GuestCheckedIn` - Guest checked in
- `GuestCheckedOut` - Guest checked out

### Room Events

- `RoomStatusChanged` - Room status updated

### Notification Events

- `NewNotification` - New user notification

## Usage

### PHP Backend

```php
use App\Events\BookingStatusChanged;

// Fire an event
event(new BookingStatusChanged($booking, $oldStatus, $newStatus, $userId));
```

### JavaScript Client

```javascript
import HotelCRMEcho from './echo';

// Subscribe to bookings
HotelCRMEcho.initBookingsChannel();

// Subscribe to a specific booking
HotelCRMEcho.subscribeToBooking(bookingId);

// Listen for events
HotelCRMEcho.on('booking.status.changed', (data) => {
    console.log('Booking status changed:', data);
});
```

### Vue Components

```vue
<template>
    <NotificationBell :user-id="userId" />
    <BookingStatusBadge :status="booking.status" :booking-id="booking.id" />
    <RoomStatusIndicator :room-id="room.id" :status="room.status" />
</template>

<script>
import NotificationBell from './components/NotificationBell.vue';
import BookingStatusBadge from './components/BookingStatusBadge.vue';
import RoomStatusIndicator from './components/RoomStatusIndicator.vue';

export default {
    components: { NotificationBell, BookingStatusBadge, RoomStatusIndicator }
}
</script>
```

## NPM Packages

Install required packages:

```bash
npm install laravel-echo pusher-js
```

## Testing

Test WebSocket connection:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Check broadcasting configuration:

```bash
php artisan config:clear
php artisan broadcasting:auth
```

## Troubleshooting

1. **Connection refused**: Check if Reverb container is running
2. **Auth errors**: Verify channel authorization in BroadcastServiceProvider
3. **CORS errors**: Check allowed_origins in config/reverb.php