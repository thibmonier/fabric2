<?php

declare(strict_types=1);

// Story: US-058

namespace App\Statistiques\Domain;

/** Filtre de l'écran Staffing : ne garde que les affectations et les besoins des projets d'un client et/ou d'un type (US-058, CA-3). */
final readonly class FiltreAffectations
{
    private function __construct(public ?string $client, public ?string $type) {}

    /** @throws \InvalidArgumentException client ou type hors de leur liste */
    public static function depuis(?string $client, ?string $type): self
    {
        return new self(FiltresDashboard::client($client), FiltresDashboard::type($type));
    }

    public function estActif(): bool
    {
        return null !== $this->client || null !== $this->type;
    }
}
