<?php
// =======================================
// اسم الملف: AppliesTableQueries.php
// الوصف: وحدة تحكم — AppliesTableQueries
// =======================================



namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait AppliesTableQueries
{
    // دالة: تنفيذ applyTableQuery
    protected function applyTableQuery(Builder $query, Request $request, array $searchableColumns, array $sortableColumns, string $defaultSort = 'id', string $defaultDirection = 'desc'): Builder
    {
        $search = trim((string) $request->input('search', ''));
        if ($search !== '' && $searchableColumns !== []) {
            $query->where(function ($q) use ($searchableColumns, $search) {
                foreach ($searchableColumns as $col) {
                    $q->orWhere($col, 'like', '%'.$search.'%');
                }
            });
        }

        $sort = $request->input('sort', $defaultSort);
        $direction = strtolower((string) $request->input('direction', $defaultDirection)) === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, $sortableColumns, true)) {
            $sort = $defaultSort;
        }

        return $query->orderBy($sort, $direction);
    }

    /**
     * @return array{search: ?string, sort: string, direction: string}
     */
    protected function tableFilters(Request $request, string $defaultSort, string $defaultDirection = 'desc'): array
    {
        return [
            'search' => $request->input('search') ?: null,
            'sort' => $request->input('sort', $defaultSort),
            'direction' => $request->input('direction', $defaultDirection),
        ];
    }

    // دالة: تنفيذ paginateTable
    protected function paginateTable(Builder $query, Request $request, array $searchable, array $sortable, string $defaultSort = 'id', string $defaultDirection = 'desc', int $perPage = 15): LengthAwarePaginator
    {
        $this->applyTableQuery($query, $request, $searchable, $sortable, $defaultSort, $defaultDirection);

        return $query->paginate((int) $request->input('per_page', $perPage))->withQueryString();
    }
}
