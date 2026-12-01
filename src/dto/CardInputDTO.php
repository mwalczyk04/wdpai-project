<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Plain data transfer object carrying one submitted flashcard row.
 */
final class CardInputDTO
{
    public function __construct(
        public ?int $id,
        public string $front,
        public string $back,
        public string $example = '',
        public bool $delete = false,
    ) {
    }
}
