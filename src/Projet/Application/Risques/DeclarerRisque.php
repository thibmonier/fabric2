<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

final readonly class DeclarerRisque
{
    public function __construct(public string $projetId, public string $libelle, public string $gravite, public string $action, public string $responsable, public string $echeance, public string $auteur) {}
}
