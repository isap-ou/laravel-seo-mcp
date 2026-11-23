<?php

namespace Isapp\SeoMcp\Http\Concerns;

use Spatie\LaravelData\Data;

/**
 * The paging of the list routes (sitemap, pages): "offset" and "limit" in the query, and the total in the answer.
 */
trait PagesResults
{
    /**
     * The validation rules of "offset" and "limit". The limit is 1 to 1000.
     *
     * @return array<string, array<int, string>>
     */
    protected function pagingRules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Read all items once, because the total needs every item, and keep the items of the page.
     *
     * @template T of Data
     *
     * @param  iterable<T>  $items
     * @return array{total: int, offset: int, limit: int, items: list<T>}
     */
    protected function window(iterable $items, ?int $offset, ?int $limit): array
    {
        $offset ??= 0;
        $limit ??= 200;

        // iterator_to_array() without keys: a generator with "yield from" repeats its keys.
        $all = \is_array($items) ? array_values($items) : iterator_to_array($items, false);

        return [
            'total' => \count($all),
            'offset' => $offset,
            'limit' => $limit,
            'items' => \array_slice($all, $offset, $limit),
        ];
    }
}
