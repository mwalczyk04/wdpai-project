<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Plain data transfer object carrying deck form inputs and submitted card rows.
 */
final class DeckFormDTO
{
    /** @param list<CardInputDTO> $cards */
    public function __construct(
        public string $title,
        public string $description,
        public string $language,
        public string $cefrLevel,
        public string $status,
        public array $cards = [],
        public bool $removeCover = false,
    ) {
    }
}
