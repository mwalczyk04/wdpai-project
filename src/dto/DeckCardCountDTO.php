<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Flat read DTO populated via PDO::FETCH_CLASS for aggregated card counts per deck.
 */
final class DeckCardCountDTO
{
    public int $deck_id;
    public int $cards_count;
}
