<?php

namespace App\Domains\Report\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'type_label' => $this->getTypeLabel(),
            'description' => $this->description,
            'parameters' => $this->parameters,
            'result' => $this->when($this->isCompleted(), $this->result),
            'result_size' => $this->result_size,
            'generated_by' => $this->generated_by,
            'generated_at' => $this->generated_at?->toIso8601String(),
            'is_scheduled' => $this->is_scheduled,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'recurrence_pattern' => $this->recurrence_pattern,
            'recipients' => $this->recipients,
            'format' => $this->format,
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'error_message' => $this->when($this->isFailed(), $this->error_message),
            'generation_duration' => $this->generation_duration,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            
            // Relationships
            'generated_by_user' => $this->whenLoaded('generatedByUser', function () {
                return $this->generatedByUser ? [
                    'id' => $this->generatedByUser->id,
                    'name' => $this->generatedByUser->name,
                    'email' => $this->generatedByUser->email,
                ] : null;
            }),
        ];
    }

    /**
     * Get type label.
     */
    protected function getTypeLabel(): string
    {
        $labels = [
            'occupancy' => 'Загрузка',
            'revenue' => 'Выручка',
            'guest' => 'Гости',
            'staff' => 'Персонал',
            'financial' => 'Финансы',
            'booking' => 'Бронирования',
            'custom' => 'Пользовательский',
        ];

        return $labels[$this->type] ?? $this->type;
    }

    /**
     * Get status label.
     */
    protected function getStatusLabel(): string
    {
        $labels = [
            'pending' => 'Ожидает',
            'processing' => 'В процессе',
            'completed' => 'Завершён',
            'failed' => 'Ошибка',
        ];

        return $labels[$this->status] ?? $this->status;
    }
}