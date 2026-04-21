<?php

namespace App\Domains\Report\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardStatsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'today' => [
                'check_ins' => $this['today']['check_ins'] ?? 0,
                'check_outs' => $this['today']['check_outs'] ?? 0,
                'current_occupancy' => $this['today']['current_occupancy'] ?? 0,
                'occupied_rooms' => $this['today']['occupied_rooms'] ?? 0,
                'total_rooms' => $this['today']['total_rooms'] ?? 0,
            ],
            'monthly' => [
                'bookings' => $this['monthly']['bookings'] ?? 0,
                'revenue' => $this['monthly']['revenue'] ?? 0,
                'revenue_change_percent' => $this['monthly']['revenue_change_percent'] ?? 0,
            ],
            'weekly' => [
                'bookings' => $this['weekly']['bookings'] ?? 0,
                'revenue' => $this['weekly']['revenue'] ?? 0,
            ],
            'pending' => [
                'bookings' => $this['pending']['bookings'] ?? 0,
                'invoices' => $this['pending']['invoices'] ?? 0,
            ],
            'recent_bookings' => $this['recent_bookings'] ?? [],
            'room_statuses' => $this['room_statuses'] ?? [],
            'guests' => [
                'total' => $this['guests']['total'] ?? 0,
                'active' => $this['guests']['active'] ?? 0,
                'vip' => $this['guests']['vip'] ?? 0,
            ],
            'staff' => [
                'total' => $this['staff']['total'] ?? 0,
                'active' => $this['staff']['active'] ?? 0,
            ],
        ];
    }
}