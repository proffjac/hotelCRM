<?php

use App\Broadcasting\BookingChannel;
use App\Broadcasting\NotificationChannel;
use App\Broadcasting\RoomChannel;
use App\Broadcasting\StaffChannel;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the broadcast channels for your application.
| These channels are used for authenticating users for private channels
| and for presence channels.
|
*/

/* -----------------------------------------------------------------------------
 * Private Channels
 * -----------------------------------------------------------------------------
 |
 | Private channels require authentication and authorization. The user must
 | be logged in and pass the channel authorization check.
 |
 */

Broadcast::channel('booking.{id}', BookingChannel::class);

Broadcast::channel('notifications.{userId}', NotificationChannel::class);

/* -----------------------------------------------------------------------------
 * Presence Channels
 * -----------------------------------------------------------------------------
 |
 | Presence channels are like private channels but also track which users
 | are currently subscribed to the channel. This is useful for features
 | like showing who is currently viewing a room or page.
 |
 */

Broadcast::channel('room.{id}', RoomChannel::class);

Broadcast::channel('staff', StaffChannel::class);

/* -----------------------------------------------------------------------------
 * Public Channels
 * -----------------------------------------------------------------------------
 |
 | Public channels are open to everyone and don't require authentication.
 | Anyone can subscribe to these channels.
 |
 */

// All bookings channel - for dashboard updates
Broadcast::channel('bookings', function () {
    return true;
});

// All rooms channel - for room status updates
Broadcast::channel('rooms', function () {
    return true;
});

// Floor-specific rooms channel
Broadcast::channel('rooms.floor.{floor}', function ($user, $floor) {
    return true;
});