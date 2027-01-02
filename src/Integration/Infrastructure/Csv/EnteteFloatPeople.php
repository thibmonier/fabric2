<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Csv;

/** Préambule et en-tête d'un export « people » : organisation, date d'export (heure de Paris) et lundis des colonnes de semaines. */
final readonly class EnteteFloatPeople
{
    /** @param list<string> $semaines lundis AAAA-MM-JJ, dans l'ordre des colonnes */
    public function __construct(public string $organisation, public \DateTimeImmutable $exporteLe, public array $semaines) {}
}
