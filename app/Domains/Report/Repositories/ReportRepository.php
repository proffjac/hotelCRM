<?php

namespace App\Domains\Report\Repositories;

use App\Domains\Report\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReportRepository
{
    /**
     * Find report by ID.
     */
    public function find(string $id): ?Report
    {
        return Report::with(['generatedByUser'])->find($id);
    }

    /**
     * Find report by ID or fail.
     */
    public function findOrFail(string $id): Report
    {
        return Report::with(['generatedByUser'])->findOrFail($id);
    }

    /**
     * Get all reports with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Report::with(['generatedByUser']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all reports.
     */
    public function all(array $filters = []): Collection
    {
        $query = Report::with(['generatedByUser']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new report.
     */
    public function create(array $data): Report
    {
        return DB::transaction(function () use ($data) {
            return Report::create($data);
        });
    }

    /**
     * Update a report.
     */
    public function update(Report $report, array $data): Report
    {
        return DB::transaction(function () use ($report, $data) {
            $report->update($data);
            return $report->fresh(['generatedByUser']);
        });
    }

    /**
     * Delete a report.
     */
    public function delete(Report $report): bool
    {
        return DB::transaction(function () use ($report) {
            return $report->delete();
        });
    }

    /**
     * Get reports by type.
     */
    public function byType(string $type): Builder
    {
        return Report::byType($type)->with(['generatedByUser']);
    }

    /**
     * Get reports by generator (user).
     */
    public function byGenerator(string $userId): Builder
    {
        return Report::byUser($userId)->with(['generatedByUser']);
    }

    /**
     * Get recent reports.
     */
    public function recent(int $limit = 10): Collection
    {
        return Report::with(['generatedByUser'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get reports generated between dates.
     */
    public function generatedBetween(string $start, string $end): Builder
    {
        return Report::generatedBetween($start, $end)->with(['generatedByUser']);
    }

    /**
     * Get reports by status.
     */
    public function byStatus(string $status): Builder
    {
        return Report::byStatus($status)->with(['generatedByUser']);
    }

    /**
     * Search reports by name.
     */
    public function search(string $searchTerm): Builder
    {
        return Report::search($searchTerm)->with(['generatedByUser']);
    }

    /**
     * Get scheduled reports.
     */
    public function scheduled(): Builder
    {
        return Report::scheduled()->with(['generatedByUser']);
    }

    /**
     * Get pending reports.
     */
    public function pending(): Builder
    {
        return Report::byStatus('pending')->with(['generatedByUser']);
    }

    /**
     * Get failed reports.
     */
    public function failed(): Builder
    {
        return Report::byStatus('failed')->with(['generatedByUser']);
    }

    /**
     * Get completed reports.
     */
    public function completed(): Builder
    {
        return Report::byStatus('completed')->with(['generatedByUser']);
    }

    /**
     * Get report statistics.
     */
    public function getStatistics(?string $from = null, ?string $to = null): array
    {
        $query = Report::query();

        if ($from) {
            $query->where('created_at', '>=', $from);
        }

        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        return [
            'total' => (clone $query)->count(),
            'by_type' => (clone $query)
                ->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->get()
                ->mapWithKeys(fn ($item) => [$item->type => $item->count])
                ->toArray(),
            'by_status' => (clone $query)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->mapWithKeys(fn ($item) => [$item->status => $item->count])
                ->toArray(),
            'generated_today' => (clone $query)
                ->whereDate('created_at', today())
                ->count(),
            'generated_this_month' => (clone $query)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
        ];
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['generated_by'])) {
            $query->where('generated_by', $filters['generated_by']);
        }

        if (isset($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['is_scheduled'])) {
            $query->where('is_scheduled', $filters['is_scheduled']);
        }
    }

    /**
     * Bulk delete reports.
     */
    public function bulkDelete(array $ids): int
    {
        return DB::transaction(function () use ($ids) {
            return Report::whereIn('id', $ids)->delete();
        });
    }

    /**
     * Duplicate a report.
     */
    public function duplicate(Report $report): Report
    {
        return DB::transaction(function () use ($report) {
            return Report::create([
                'name' => $report->name . ' (копия)',
                'type' => $report->type,
                'description' => $report->description,
                'parameters' => $report->parameters,
                'result' => null,
                'generated_by' => null,
                'generated_at' => null,
                'status' => 'pending',
            ]);
        });
    }
}