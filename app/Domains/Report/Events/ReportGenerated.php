<?php

namespace App\Domains\Report\Events;

use App\Domains\Report\Models\Report;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReportGenerated
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Report $report
    ) {}

    /**
     * Get the report associated with this event.
     */
    public function getReport(): Report
    {
        return $this->report;
    }
}