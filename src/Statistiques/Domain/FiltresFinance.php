<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Filtres de l'écran et de l'API Finance : période, client (identifiant), type de projet et chef de projet (code), les trois derniers facultatifs. */
final readonly class FiltresFinance
{
    public const array TYPES = FiltresDashboard::TYPES;

    public function __construct(public PeriodeFinance $periode, public ?string $client, public ?string $type, public ?string $chefProjet = null) {}

    /** @throws \InvalidArgumentException période, client, type ou chef de projet hors de ce que l'écran propose */
    public static function depuis(?string $periode, ?string $client, ?string $type, ?string $chefProjet = null): self
    {
        return new self(PeriodeFinance::depuis($periode), FiltresDashboard::client($client), FiltresDashboard::type($type), FiltresDashboard::chefProjet($chefProjet));
    }

    public function estActif(): bool
    {
        return null !== $this->client || null !== $this->type || null !== $this->chefProjet;
    }
}
