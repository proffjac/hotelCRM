<?php

namespace App\Domains\Finance\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class InvoiceCollection extends ResourceCollection
{
    /**
     * The resource that this resource collects.
     *
     * @var string
     */
    public $collects = InvoiceResource::class;

    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
            'summary' => $this->getSummary(),
        ];
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'total' => $this->total(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }

    /**
     * Get summary statistics for the collection.
     */
    protected function getSummary(): array
    {
        $collection = $this->collection;

        $total = $collection->sum('total');
        $paid = $collection->where('status', 'paid')->sum('total');
        $pending = $collection->whereIn('status', ['issued', 'overdue'])->sum('total');
        $overdue = $collection->where('status', 'overdue')->count();

        return [
            'total_amount' => (float) $total,
            'paid_amount' => (float) $paid,
            'pending_amount' => (float) $pending,
            'overdue_count' => $overdue,
            'count' => $collection->count(),
        ];
    }
}