<?php

namespace App\Domains\Communication\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CommunicationCollection extends ResourceCollection
{
    /**
     * The resource that this resource collects.
     */
    public $collects = CommunicationResource::class;

    /**
     * Transform the resource collection into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
            'meta' => [
                'current_page' => $this->currentPage(),
                'from' => $this->from(),
                'last_page' => $this->lastPage(),
                'per_page' => $this->perPage(),
                'to' => $this->to(),
                'total' => $this->total(),
            ],
            'links' => [
                'first' => $this->url(1),
                'last' => $this->url($this->lastPage()),
                'prev' => $this->previousPageUrl(),
                'next' => $this->nextPageUrl(),
            ],
        ];
    }
}