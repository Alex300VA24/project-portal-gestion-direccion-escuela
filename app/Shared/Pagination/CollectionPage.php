<?php

namespace App\Shared\Pagination;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class CollectionPage
{
    public static function make(Collection $items, int $perPage = 20, string $pageName = 'page'): LengthAwarePaginator
    {
        $total = $items->count();
        $page = min(LengthAwarePaginator::resolveCurrentPage($pageName), max(1, (int) ceil($total / $perPage)));

        return (new LengthAwarePaginator($items->forPage($page, $perPage), $total, $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => $pageName,
        ]))->withQueryString();
    }
}
