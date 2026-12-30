<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Echeancier\ConsulterEcheancierHandler;
use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\StatutEcheance;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use PHPUnit\Framework\TestCase;

// US-009 : consultation de l'échéancier et recalcul des alertes (CA-1 à CA-4), horloge injectée.
final class EcheancierHandlersTest extends TestCase
{
    private const string PROJET = 'p1';

    private EcheancesEnMemoire $base;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = new EcheancesEnMemoire();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-18T09:00:00+01:00'));
    }

    public function testLesEcheancesSontTrieesParDateAvecLeurStatutEnToutesLettres(): void
    {
        $this->base->avec(
            $this->echeance('e3', '2027-05-28', '130', StatutEcheance::AFacturer),
            $this->echeance('e1', '2026-09-15', '21600', StatutEcheance::Encaissee, '2026-09-16'),
            $this->echeance('e2', '2026-12-10', '14400', StatutEcheance::Facturee, '2026-12-11'),
        );

        $echeancier = $this->consulter();

        self::assertSame(['e1', 'e2', 'e3'], array_map(static fn($l): string => $l->id, $echeancier->lignes));
        self::assertSame(['Encaissée', 'Facturée', 'À facturer'], array_map(static fn($l): string => $l->statut->libelle(), $echeancier->lignes));
        self::assertNull($echeancier->alerte);
        self::assertSame('36130.00', $echeancier->montantTotal);
        self::assertSame('36000.00', $echeancier->montantFacture);
        self::assertSame('21600.00', $echeancier->montantEncaisse);
    }

    public function testUnProjetSansEcheanceDonneUnEcheancierVide(): void
    {
        $echeancier = $this->consulter();

        self::assertSame([], $echeancier->lignes);
        self::assertNull($echeancier->alerte);
        self::assertNull($echeancier->montantTotal);
    }

    public function testConsulterNEcritRien(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-12', '14400', StatutEcheance::AFacturer));

        $echeancier = $this->consulter();

        self::assertCount(0, $this->base->alertes);
        self::assertSame(NiveauAlerte::Orange, $echeancier->alerte?->niveau);
    }

    public function testUneEcheanceDepasseeDe6JoursNonFactureeCreeUneAlerteOrange(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-12', '14400', StatutEcheance::AFacturer));
        $this->recalculer();

        $echeancier = $this->consulter();

        self::assertCount(1, $this->base->alertes);
        self::assertSame(NiveauAlerte::Orange, $echeancier->alerte?->niveau);
        self::assertSame(6, $echeancier->alerte->retardJours);
        self::assertSame('Revue trimestrielle', $echeancier->alerte->libelleEcheance);
        self::assertSame('Échéance non facturée : 6 jours pour un seuil à surveiller de 5 jours.', $echeancier->alerte->message());
        self::assertSame('6 jours de retard', $echeancier->lignes[0]->retardLibelle());
    }

    public function testUneEcheanceDepasseeDe16JoursPasseRougeSansCreerUneSecondeAlerte(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-12', '14400', StatutEcheance::AFacturer));
        $this->recalculer();
        $this->horloge->instant = new \DateTimeImmutable('2027-01-28T09:00:00+01:00');
        $this->recalculer();

        $echeancier = $this->consulter();

        self::assertCount(1, $this->base->alertes);
        self::assertSame(NiveauAlerte::Rouge, $echeancier->alerte?->niveau);
        self::assertSame('Échéance non facturée : 16 jours pour un seuil critique de 15 jours.', $echeancier->alerte->message());
    }

    public function testRecalculerDeuxFoisNeCreeQuUneAlerte(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-12', '14400', StatutEcheance::AFacturer));

        $this->recalculer();
        $this->recalculer();

        self::assertCount(1, $this->base->alertes);
    }

    public function testUneEcheanceFactureeCloseLAlerteExistante(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-02', '14400', StatutEcheance::AFacturer));
        $this->recalculer();
        self::assertCount(1, $this->base->alertes);
        $this->base->echeances = [$this->echeance('e1', '2027-01-02', '14400', StatutEcheance::Facturee, '2027-01-17')];
        $this->recalculer();

        $echeancier = $this->consulter();

        self::assertSame([], $this->base->alertes);
        self::assertCount(1, $this->base->closes);
        self::assertNull($echeancier->alerte);
        self::assertNull($echeancier->lignes[0]->niveau);
    }

    public function testUneEcheanceFactureeEnRetardNeCreeAucuneAlerte(): void
    {
        $this->base->avec($this->echeance('e1', '2026-12-01', '14400', StatutEcheance::Facturee, '2026-12-20'));

        $this->recalculer();

        self::assertSame([], $this->base->alertes);
        self::assertSame([], $this->base->closes);
    }

    public function testLAlerteAfficheeEstLaPlusGrave(): void
    {
        $this->base->avec(
            $this->echeance('e1', '2027-01-10', '1000', StatutEcheance::AFacturer),
            $this->echeance('e2', '2027-01-01', '2000', StatutEcheance::Prevue),
        );
        $this->recalculer();

        $alerte = $this->consulter()->alerte;

        self::assertSame(NiveauAlerte::Rouge, $alerte?->niveau);
        self::assertSame('e2', $alerte->echeanceId);
        self::assertCount(2, $this->base->alertes);
    }

    public function testMasquerRetireTousLesMontants(): void
    {
        $this->base->avec($this->echeance('e1', '2027-01-12', '14400', StatutEcheance::AFacturer));

        $masque = $this->consulter()->masquer('Masqué : moins de 3 personnes');

        self::assertSame('Masqué : moins de 3 personnes', $masque->raisonMasquage);
        self::assertNull($masque->montantTotal);
        self::assertNull($masque->montantFacture);
        self::assertNull($masque->lignes[0]->montant);
        self::assertNull($masque->alerte?->montant);
        self::assertSame('2027-01-12', $masque->lignes[0]->datePrevue->format('Y-m-d'));
    }

    private function consulter(): \App\Projet\Application\Echeancier\Echeancier
    {
        return (new ConsulterEcheancierHandler($this->base, $this->base, $this->horloge))(self::PROJET);
    }

    private function recalculer(): void
    {
        ($this->recalculateur())(self::PROJET);
    }

    private function recalculateur(): RecalculerEcheancesHandler
    {
        return new RecalculerEcheancesHandler($this->base, $this->base, $this->base, $this->horloge);
    }

    private function echeance(string $id, string $date, string $montant, StatutEcheance $statut, ?string $facturation = null): Echeance
    {
        return new Echeance($id, self::PROJET, 'Revue trimestrielle', new \DateTimeImmutable($date), $montant, $statut, null === $facturation ? null : new \DateTimeImmutable($facturation));
    }
}
