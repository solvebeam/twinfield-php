<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Finder;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use SolveBeam\Twinfield\UnexpectedResponseException;

/**
 * One page of Finder results.
 *
 * Column names are in the language of the Twinfield user (e.g. "Naam"),
 * so read values by position rather than by column name.
 *
 * @implements IteratorAggregate<int, list<string>>
 */
final readonly class FinderResult implements IteratorAggregate, Countable
{
    /**
     * @param list<string> $columns
     * @param list<list<string>> $rows
     * @param list<FinderMessage> $messages Messages of type `Warning` or `Informational`; empty when there
     *                                      are none. Errors throw a `FinderException`.
     */
    public function __construct(
        public int $totalRows,
        public array $columns,
        public array $rows,
        public array $messages = [],
    ) {
    }

    /**
     * @internal
     *
     * @param list<FinderMessage> $messages
     */
    public static function fromResponse(SearchResponse $response, array $messages = []): self
    {
        $data = $response->data
            ?? throw new UnexpectedResponseException('Finder response has no <data> element.');

        // Empty arrays (<Columns>, <Items>) can be left out of the XML.
        return new self(
            totalRows: $data->totalRows,
            columns: array_values($data->columns->items ?? []),
            rows: array_values(array_map(
                static fn ($row): array => array_values($row->items),
                $data->items->items ?? [],
            )),
            messages: $messages,
        );
    }

    /**
     * Rows on this page; see $totalRows for the total over all pages.
     */
    public function count(): int
    {
        return count($this->rows);
    }

    /**
     * @return ArrayIterator<int, list<string>>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->rows);
    }
}
