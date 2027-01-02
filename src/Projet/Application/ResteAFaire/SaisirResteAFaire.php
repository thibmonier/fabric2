<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Application\ResteAFaire;

final readonly class SaisirResteAFaire
{
    public function __construct(public string $lotId, public string $jours, public ?string $commentaire, public string $auteur, public ?string $profil = null) {}
}
