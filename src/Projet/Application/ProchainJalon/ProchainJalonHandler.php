<?php

declare(strict_types=1);

// Story: US-013

namespace App\Projet\Application\ProchainJalon;

use App\Projet\Domain\Jalon;
use App\Projet\Domain\JalonRepository;
use App\Projet\Domain\PointHebdo;
use App\Shared\Domain\Horloge;

/** Prochain jalon d'un projet, à partir du lundi de la semaine en cours : même règle que le point hebdomadaire. */
final readonly class ProchainJalonHandler
{
    public function __construct(private JalonRepository $jalons, private Horloge $horloge) {}

    public function __invoke(string $projetId): ?Jalon
    {
        return $this->jalons->prochain($projetId, PointHebdo::lundiDe($this->horloge->maintenant()));
    }
}
