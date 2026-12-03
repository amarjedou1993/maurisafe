<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Shared behaviour of the back-office lists: rows per page, column sorting
 * and the "Showing 1 to 25 of 140" pager. Everything lives in the URL, so a
 * filtered, sorted page survives a refresh and can be shared as a link.
 *
 *   $list = ListView::from($request, ['received' => 'created_at', 'name' => 'full_name'], 'received', 'desc');
 *   $rows = $list->paginate($query);
 */
class ListView
{
    public const PER_PAGE = [10, 25, 50, 100];

    public const DEFAULT_PER_PAGE = 25;

    /**
     * @param  array<string, string|\Closure>  $columns  sort key in the URL => column name, or a closure(Builder, string $dir)
     */
    private function __construct(
        public readonly array $columns,
        public readonly string $sort,
        public readonly string $dir,
        public readonly int $perPage,
        public readonly string $defaultSort,
        public readonly string $defaultDir,
    ) {}

    public static function from(Request $request, array $columns, string $defaultSort, string $defaultDir = 'asc'): self
    {
        $sort = (string) $request->query('sort', '');
        $sort = array_key_exists($sort, $columns) ? $sort : $defaultSort;

        $dir = strtolower((string) $request->query('dir', ''));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $sort === $defaultSort ? $defaultDir : 'asc';
        }

        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : self::DEFAULT_PER_PAGE;

        return new self($columns, $sort, $dir, $perPage, $defaultSort, $defaultDir);
    }

    /** Apply the chosen order (plus a stable tie-breaker) to a query. */
    public function applySort(Builder $query): Builder
    {
        $column = $this->columns[$this->sort];

        if ($column instanceof \Closure) {
            $column($query, $this->dir);
        } else {
            $query->orderBy($column, $this->dir);
        }

        return $query->orderBy($query->getModel()->getQualifiedKeyName(), $this->dir);
    }

    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $this->applySort($query)->paginate($this->perPage)->withQueryString();
    }

    /** True when the list is in its default order (so grouping by the default column still makes sense). */
    public function isDefaultSort(): bool
    {
        return $this->sort === $this->defaultSort;
    }

    /** URL of the current page sorted by $key: first click ascending (or the default direction), next click flips it. */
    public function sortUrl(string $key): string
    {
        $dir = $this->sort === $key
            ? ($this->dir === 'asc' ? 'desc' : 'asc')
            : ($key === $this->defaultSort ? $this->defaultDir : 'asc');

        $query = array_merge(request()->query(), ['sort' => $key, 'dir' => $dir]);
        unset($query['page']);
        if ($key === $this->defaultSort && $dir === $this->defaultDir) {
            unset($query['sort'], $query['dir']);
        }

        return request()->url().($query ? '?'.http_build_query($query) : '');
    }

    /** "ascending", "descending" or "none", for aria-sort. */
    public function ariaSort(string $key): string
    {
        if ($this->sort !== $key) {
            return 'none';
        }

        return $this->dir === 'asc' ? 'ascending' : 'descending';
    }
}
