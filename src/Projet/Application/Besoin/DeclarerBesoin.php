<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

final readonly class DeclarerBesoin
{
    public function __construct(public string $projetId, public string $profil, public string $jours, public string $du, public string $au, public string $certitude, public string $auteur) {}
}
