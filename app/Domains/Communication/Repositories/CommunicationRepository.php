<?php

namespace App\Domains\Communication\Repositories;

use App\Domains\Communication\Models\Communication;
use App\Domains\Communication\Models\CommunicationTemplate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CommunicationRepository
{
    /**
     * Find communication by ID.
     */
    public function find(string $id): ?Communication
    {
        return Communication::with(['guest', 'booking', 'template'])->find($id);
    }

    /**
     * Find communication by ID or fail.
     */
    public function findOrFail(string $id): Communication
    {
        return Communication::with(['guest', 'booking', 'template'])->findOrFail($id);
    }

    /**
     * Get all communications with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Communication::with(['guest', 'booking', 'template']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all communications.
     */
    public function all(array $filters = []): Collection
    {
        $query = Communication::with(['guest', 'booking', 'template']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new communication.
     */
    public function create(array $data): Communication
    {
        return DB::transaction(function () use ($data) {
            return Communication::create($data);
        });
    }

    /**
     * Update a communication.
     */
    public function update(Communication $communication, array $data): Communication
    {
        return DB::transaction(function () use ($communication, $data) {
            $communication->update($data);
            return $communication->fresh(['guest', 'booking', 'template']);
        });
    }

    /**
     * Delete a communication.
     */
    public function delete(Communication $communication): bool
    {
        return DB::transaction(function () use ($communication) {
            return $communication->delete();
        });
    }

    /**
     * Get communications by guest.
     */
    public function getByGuest(string $guestId, int $perPage = 15): LengthAwarePaginator
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->where('guest_id', $guestId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get unread communications.
     */
    public function getUnread(): Collection
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->where('status', '!=', Communication::STATUS_READ)
            ->where('direction', Communication::DIRECTION_INBOUND)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get communications by channel.
     */
    public function byChannel(string $channel): Builder
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->where('channel', $channel);
    }

    /**
     * Get communications by direction.
     */
    public function byDirection(string $direction): Builder
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->where('direction', $direction);
    }

    /**
     * Get communications by status.
     */
    public function byStatus(string $status): Builder
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->where('status', $status);
    }

    /**
     * Find template by ID.
     */
    public function findTemplate(string $id): ?CommunicationTemplate
    {
        return CommunicationTemplate::find($id);
    }

    /**
     * Find template by ID or fail.
     */
    public function findTemplateOrFail(string $id): CommunicationTemplate
    {
        return CommunicationTemplate::findOrFail($id);
    }

    /**
     * Create a new template.
     */
    public function createTemplate(array $data): CommunicationTemplate
    {
        return DB::transaction(function () use ($data) {
            return CommunicationTemplate::create($data);
        });
    }

    /**
     * Update a template.
     */
    public function updateTemplate(CommunicationTemplate $template, array $data): CommunicationTemplate
    {
        return DB::transaction(function () use ($template, $data) {
            $template->update($data);
            return $template->fresh();
        });
    }

    /**
     * Delete a template.
     */
    public function deleteTemplate(CommunicationTemplate $template): bool
    {
        return DB::transaction(function () use ($template) {
            return $template->delete();
        });
    }

    /**
     * Get all templates.
     */
    public function getAllTemplates(array $filters = []): Collection
    {
        $query = CommunicationTemplate::query();

        if (isset($filters['channel'])) {
            $query->where('channel', $filters['channel']);
        }

        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Get active templates by channel.
     */
    public function getActiveTemplatesByChannel(string $channel): Collection
    {
        return CommunicationTemplate::where('channel', $channel)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Get communication statistics.
     */
    public function getStatistics(?string $from = null, ?string $to = null): array
    {
        $query = Communication::query();

        if ($from) {
            $query->where('created_at', '>=', $from);
        }

        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        $total = (clone $query)->count();
        $sent = (clone $query)->whereIn('status', [
            Communication::STATUS_SENT,
            Communication::STATUS_DELIVERED,
            Communication::STATUS_READ,
        ])->count();
        $delivered = (clone $query)->whereIn('status', [
            Communication::STATUS_DELIVERED,
            Communication::STATUS_READ,
        ])->count();
        $failed = (clone $query)->where('status', Communication::STATUS_FAILED)->count();
        $pending = (clone $query)->where('status', Communication::STATUS_PENDING)->count();

        $byChannel = [
            CommunicationTemplate::CHANNEL_EMAIL => (clone $query)->where('channel', CommunicationTemplate::CHANNEL_EMAIL)->count(),
            CommunicationTemplate::CHANNEL_SMS => (clone $query)->where('channel', CommunicationTemplate::CHANNEL_SMS)->count(),
            CommunicationTemplate::CHANNEL_MESSENGER => (clone $query)->where('channel', CommunicationTemplate::CHANNEL_MESSENGER)->count(),
        ];

        return [
            'total' => $total,
            'sent' => $sent,
            'delivered' => $delivered,
            'failed' => $failed,
            'pending' => $pending,
            'by_channel' => $byChannel,
            'delivery_rate' => $total > 0 ? round(($delivered / $sent) * 100, 2) : 0,
        ];
    }

    /**
     * Get scheduled communications.
     */
    public function getScheduled(): Collection
    {
        return Communication::with(['guest', 'booking', 'template'])
            ->scheduled()
            ->orderBy('scheduled_at')
            ->get();
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['guest_id'])) {
            $query->where('guest_id', $filters['guest_id']);
        }

        if (isset($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        if (isset($filters['channel'])) {
            $query->where('channel', $filters['channel']);
        }

        if (isset($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['template_id'])) {
            $query->where('template_id', $filters['template_id']);
        }

        if (isset($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('recipient', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%");
            });
        }
    }
}