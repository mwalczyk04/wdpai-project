<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Input data transfer object for creating or editing a forum thread.
 */
final readonly class ForumThreadDTO
{
    public function __construct(
        public string $title,
        public string $body,
        public string $language,
        public string $category,
    ) {
    }
}
