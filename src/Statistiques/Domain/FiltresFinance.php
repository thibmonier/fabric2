<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Filtres de l'écran et de l'API Finance : période, client (identifiant) et type de projet, tous deux facultatifs. */
final readonly class FiltresFinance
{
    /** Types connus des projets importés (règle d'import) : le filtre n'en propose pas d'autres. */
    public const array TYPES = ['forfait' => 'Forfait', 'regie' => 'Régie'];

    public function __construct(public PeriodeFinance $periode, public ?string $client, public ?string $type) {}

    /** @throws \InvalidArgumentException période, client ou type hors de ce que l'écran propose */
    public static function depuis(?string $periode, ?string $client, ?string $type): self
    {
        $client = '' === $client ? null : $client;
        $type = '' === $type ? null : $type;
        if (null !== $client && 1 !== preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $client)) {
            throw new \InvalidArgumentException('Client inconnu : un identifiant attendu.');
        }
        if (null !== $type && !isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Type de projet inconnu : forfait ou regie attendu.');
        }

        return new self(PeriodeFinance::depuis($periode), $client, $type);
    }
}
