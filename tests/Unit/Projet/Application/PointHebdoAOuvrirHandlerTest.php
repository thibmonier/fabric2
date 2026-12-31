<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\PointHebdoAOuvrir\PointHebdoAOuvrirHandler;
use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\LectureEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// US-042 CA-2 et CA-3 : le menu ouvre le premier projet sans point cette semaine, sinon le premier projet (son historique, semaine en cours en tête). Horloge fixe : lundi 28/12/2026.
final class PointHebdoAOuvrirHandlerTest extends TestCase
{
    private PointsHebdoEnMemoire $points;

    protected function setUp(): void
    {
        $this->points = new PointsHebdoEnMemoire();
    }

    public function testLePremierProjetSansPointCetteSemaineEstOuvert(): void
    {
        $this->points->ajouter($this->point('a', '2026-12-28'));
        $this->points->ajouter($this->point('b', '2026-12-21'));

        self::assertSame('b', $this->handler(['a', 'b', 'c'])->projetId());
    }

    public function testQuandTousLesPointsSontFaitsLePremierProjetEstOuvert(): void
    {
        foreach (['a', 'b', 'c'] as $id) {
            $this->points->ajouter($this->point($id, '2026-12-28'));
        }

        self::assertSame('a', $this->handler(['a', 'b', 'c'])->projetId());
    }

    public function testSansProjetDansLePerimetreRienNEstOuvert(): void
    {
        self::assertNull($this->handler([])->projetId());
    }

    public function testLesProjetsSontLusParNomPourUnOrdreStable(): void
    {
        $lecture = new LectureEnMemoire([$this->projet('z', 'Zèbre'), $this->projet('a', 'Alpha')]);
        $handler = new PointHebdoAOuvrirHandler($lecture, $this->perimetre(), $this->points, new HorlogeFixe());

        self::assertSame('a', $handler->projetId());
    }

    /** @param list<string> $ids */
    private function handler(array $ids): PointHebdoAOuvrirHandler
    {
        $projets = array_map(fn(string $id): ProjetConsomme => $this->projet($id, ucfirst($id)), $ids);

        return new PointHebdoAOuvrirHandler(new LectureEnMemoire($projets), $this->perimetre(), $this->points, new HorlogeFixe());
    }

    private function perimetre(): PerimetreCourant
    {
        return new class implements PerimetreCourant {
            public function obtenir(): PerimetreProjets
            {
                return PerimetreProjets::deChefDeProjet('camille-cp');
            }
        };
    }

    private function projet(string $id, string $nom): ProjetConsomme
    {
        return new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', '10.00');
    }

    private function point(string $projetId, string $lundi): PointHebdo
    {
        $lundi = new \DateTimeImmutable($lundi);
        $cotations = Cotations::depuis(array_map(static fn(Axe $axe): Cotation => Cotation::depuis($axe->value, 'vert', 'stable'), Axe::cases()));

        return new PointHebdo('pt-' . $projetId . $lundi->format('md'), $projetId, $lundi, 'RAS', StatutGlobal::releve(Statut::Vert, Statut::Vert, null), $cotations, null, null, null, null, 'camille-cp', $lundi);
    }
}
