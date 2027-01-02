<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\FacturationEnRetard\FacturationEnRetardHandler;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\SeuilsAlertes;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\SeuilsRepository;
use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RetardFacturation;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\FinanceEnMemoire;
use PHPUnit\Framework\TestCase;

// US-039, US-059 : la facturation en retard de l'accueil est celle du dashboard Finance (même lecture), son niveau vient des seuils d'échéance.
final class FacturationEnRetardHandlerTest extends TestCase
{
    public function testLAccueilReprendLeRetardDeFinanceSansLeRecalculer(): void
    {
        $vue = $this->handler(new RetardFacturation(2, Quantite::depuis('24000.50'), 'Refonte portail', 'Jalon 1', 10, 'p1'))();

        self::assertSame(2, $vue->nombre);
        self::assertSame('24000.50', $vue->montant);
        self::assertSame('p1', $vue->plusAncienne?->projetId);
        self::assertSame('Refonte portail', $vue->plusAncienne->projetNom);
        self::assertSame('Jalon 1', $vue->plusAncienne->libelle);
        self::assertSame(10, $vue->plusAncienne->retardJours);
    }

    public function testSansRetardRienNEstEnRetard(): void
    {
        $vue = $this->handler(new RetardFacturation(0, null, null, null, 0))();

        self::assertSame(0, $vue->nombre);
        self::assertNull($vue->montant);
        self::assertNull($vue->plusAncienne);
    }

    public function testLeNiveauEstRougeAuSeuilRougeEtOrangeEnDessous(): void
    {
        self::assertSame(NiveauAlerte::Orange, $this->handler(new RetardFacturation(1, Quantite::depuis('100'), 'P', 'J', 14, 'p1'))()->plusAncienne?->niveau);
        self::assertSame(NiveauAlerte::Rouge, $this->handler(new RetardFacturation(1, Quantite::depuis('100'), 'P', 'J', 15, 'p1'))()->plusAncienne?->niveau);
    }

    public function testLaLectureEstCelleDeFinanceAuJourDeLHorlogeSansFiltre(): void
    {
        $lecture = new FinanceEnMemoire(new DonneesFinance([], [], new RetardFacturation(0, null, null, null, 0), 0));
        $handler = new FacturationEnRetardHandler($lecture, $this->seuils(), new HorlogeFixe(new \DateTimeImmutable('2027-01-18T23:30:00+00:00')));

        $handler();

        self::assertSame('2027-01-19', $lecture->dernierJour?->format('Y-m-d'), 'Jour métier à Paris.');
        self::assertFalse($lecture->derniersFiltres?->estActif());
    }

    private function handler(RetardFacturation $retard): FacturationEnRetardHandler
    {
        return new FacturationEnRetardHandler(new FinanceEnMemoire(new DonneesFinance([], [], $retard, 0)), $this->seuils(), new HorlogeFixe(new \DateTimeImmutable('2027-01-18T09:00:00+01:00')));
    }

    private function seuils(): SeuilsRepository
    {
        return new class implements SeuilsRepository {
            public function echeanceNonFacturee(): SeuilsEcheance
            {
                return new SeuilsEcheance(5, 15);
            }

            public function alertes(): SeuilsAlertes
            {
                throw new \LogicException('Non utilisé.');
            }

            public function plafondBesoins(): int
            {
                return 20;
            }
        };
    }
}
