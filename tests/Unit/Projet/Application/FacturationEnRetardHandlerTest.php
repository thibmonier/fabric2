<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\FacturationEnRetard\FacturationEnRetardHandler;
use App\Projet\Domain\Alerte;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\StatutEcheance;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use PHPUnit\Framework\TestCase;

// US-039 : facturation en retard de l'accueil du directeur (CA-1 à CA-3), horloge injectée.
final class FacturationEnRetardHandlerTest extends TestCase
{
    private EcheancesEnMemoire $base;
    private FacturationEnRetardHandler $handler;

    protected function setUp(): void
    {
        $this->base = new EcheancesEnMemoire();
        $this->handler = new FacturationEnRetardHandler($this->base, new HorlogeFixe(new \DateTimeImmutable('2027-01-18T09:00:00+01:00')));
    }

    public function testLeMontantCumuleLesEcheancesEnAlerteEtLaPlusAncienneDitSonRetard(): void
    {
        $this->base->noms = ['p1' => 'Refonte portail', 'p2' => 'TMA catalogue'];
        $this->enAlerte('e1', 'p1', '2027-01-08', '9600.50', StatutEcheance::AFacturer);
        $this->enAlerte('e2', 'p2', '2027-01-10', '14400', StatutEcheance::AFacturer);

        $vue = ($this->handler)();

        self::assertSame(2, $vue->nombre);
        self::assertSame('24000.50', $vue->montant);
        self::assertSame('p1', $vue->plusAncienne?->projetId);
        self::assertSame('Refonte portail', $vue->plusAncienne->projetNom);
        self::assertSame(10, $vue->plusAncienne->retardJours);
    }

    public function testSansAlerteRienNEstEnRetard(): void
    {
        $this->base->avec($this->echeance('e1', 'p1', '2027-01-08', '9600', StatutEcheance::AFacturer));

        $vue = ($this->handler)();

        self::assertSame(0, $vue->nombre);
        self::assertNull($vue->montant);
        self::assertNull($vue->plusAncienne);
    }

    public function testUneEcheanceFactureeNEstPlusCompteeMemeSiSonAlerteNEstPasEncoreClose(): void
    {
        $this->enAlerte('e1', 'p1', '2027-01-08', '9600', StatutEcheance::Facturee, '2027-01-17');
        $this->enAlerte('e2', 'p1', '2027-01-10', '14400', StatutEcheance::AFacturer);

        $vue = ($this->handler)();

        self::assertSame(1, $vue->nombre);
        self::assertSame('14400.00', $vue->montant);
        self::assertSame(8, $vue->plusAncienne?->retardJours);
    }

    private function enAlerte(string $id, string $projet, string $date, string $montant, StatutEcheance $statut, ?string $facturee = null): void
    {
        $echeance = $this->echeance($id, $projet, $date, $montant, $statut, $facturee);
        $this->base->avec($echeance);
        $this->base->ouvrir(new Alerte('a-' . $id, $projet, $id, 'echeance_non_facturee', NiveauAlerte::Orange, new \DateTimeImmutable('2027-01-15T08:00:00+01:00')));
    }

    private function echeance(string $id, string $projet, string $date, string $montant, StatutEcheance $statut, ?string $facturee = null): Echeance
    {
        return new Echeance($id, $projet, 'Libellé ' . $id, new \DateTimeImmutable($date), $montant, $statut, null === $facturee ? null : new \DateTimeImmutable($facturee));
    }
}
