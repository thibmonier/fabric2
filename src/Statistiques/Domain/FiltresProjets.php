<?php

declare(strict_types=1);

// Story: US-057, US-058

namespace App\Statistiques\Domain;

/** Filtres du dashboard Projets et de son API : santé, type de projet, client (identifiant) et chef de projet (code), tous facultatifs (US-058). */
final readonly class FiltresProjets
{
    public const array TYPES = FiltresDashboard::TYPES;

    private function __construct(public ?SanteProjet $sante, public ?string $type, public ?string $client, public ?string $chefProjet) {}

    /** @throws \InvalidArgumentException santé, type, client ou chef hors de ce que l'écran propose */
    public static function depuis(?string $sante, ?string $type, ?string $client, ?string $chefProjet): self
    {
        $sante = self::ou($sante);

        return new self(null === $sante ? null : SanteProjet::depuisCode($sante), FiltresDashboard::type($type), FiltresDashboard::client($client), FiltresDashboard::chefProjet($chefProjet));
    }

    public function estActif(): bool
    {
        return null !== $this->sante || null !== $this->type || null !== $this->client || null !== $this->chefProjet;
    }

    private static function ou(?string $valeur): ?string
    {
        return '' === $valeur ? null : $valeur;
    }
}
