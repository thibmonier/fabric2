<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ResteAFaire\LotsAvecDerniereSaisieHandler;
use App\Projet\Domain\LotResume;
use App\Projet\Domain\LotsDuProjet;
use App\Projet\Domain\ResteAFaire;
use App\Tests\Support\Projet\ResteAFaireEnMemoire;
use PHPUnit\Framework\TestCase;

// US-033 : une ligne par lot du projet, avec sa dernière saisie (la plus récente) ou aucune.
final class LotsAvecDerniereSaisieHandlerTest extends TestCase
{
    public function testChaqueLotPorteSaDerniereSaisieOuAucune(): void
    {
        $saisies = (new ResteAFaireEnMemoire())->avecLot('lot-a', 'p1')->avecLot('lot-b', 'p1');
        $saisies->ajouter($this->saisie('s1', 'lot-a', '30.00'));
        $saisies->ajouter($this->saisie('s2', 'lot-a', '12.50'));
        $lots = new class implements LotsDuProjet {
            public function lots(string $projetId): array
            {
                return [new LotResume('lot-a', 'Développement'), new LotResume('lot-b', 'Recette')];
            }
        };

        $lignes = (new LotsAvecDerniereSaisieHandler($lots, $saisies))('p1');

        self::assertSame(['Développement', 'Recette'], array_map(static fn($l): string => $l->lot->libelle, $lignes));
        self::assertSame('12.50', $lignes[0]->derniere?->jours);
        self::assertNull($lignes[1]->derniere);
    }

    private function saisie(string $id, string $lot, string $jours): ResteAFaire
    {
        return new ResteAFaire($id, $lot, null, $jours, null, 'camille-cp', new \DateTimeImmutable('2026-01-18T09:00:00+01:00'));
    }
}
