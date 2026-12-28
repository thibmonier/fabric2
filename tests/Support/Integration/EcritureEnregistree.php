<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\EcritureEchouee;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;

final class EcritureEnregistree implements EcritureDonnees
{
    /** @var list<list<LigneImport>> */
    public array $paquets = [];
    /** @var list<ProblemeLigne> */
    public array $problemes = [];
    /** Numéro (à partir de 1) de l'appel qui échoue comme une erreur de base de données. */
    public ?int $echecAuPaquet = null;

    public function appliquer(Source $source, TypeObjet $type, array $lignes): array
    {
        $this->paquets[] = $lignes;
        if (\count($this->paquets) === $this->echecAuPaquet) {
            throw EcritureEchouee::depuis(new \RuntimeException('connexion perdue'));
        }

        return $this->problemes;
    }
}
