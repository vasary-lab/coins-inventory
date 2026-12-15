<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Dto;

final readonly class QuotePageDto
{
    /**
     * @param list<QuoteDto> $quotes newest first
     * @param int $pages at least 1, also when there are no quotes
     */
    public function __construct(
        public array $quotes,
        public int $page,
        public int $perPage,
        public int $total,
        public int $pages,
    ) {
    }
}
