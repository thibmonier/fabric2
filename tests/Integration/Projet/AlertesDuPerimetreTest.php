<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\FiltreAlertes;
use App\Projet\Domain\NiveauAlerte;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-017 CA-1 : alertes ouvertes du périmètre, triées par gravité puis ancienneté, périmètre appliqué dans la requête.
final class AlertesDuPerimetreTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private \DateTimeImmutable $maintenant;

    protected function setUp(): void
    {
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->maintenant = new \DateTimeImmutable('2027-01-18T10:00:00+01:00');
    }

    public function testHuitAlertesSontTrieesParGravitePuisAnciennete(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        // Ouvertes à des dates distinctes : 4 critiques et 4 à surveiller, mélangées.
        $regles = ['derive_budget', 'consomme_superieur_budget', 'point_hebdo_manquant', 'reste_a_faire_ancien'];
        foreach ([[NiveauAlerte::Orange, '2027-01-10'], [NiveauAlerte::Rouge, '2027-01-12'], [NiveauAlerte::Orange, '2027-01-05'], [NiveauAlerte::Rouge, '2027-01-03']] as $i => [$niveau, $date]) {
            $this->ouvrir($projet, $regles[$i], $niveau, $date);
        }
        $autre = $this->base->creerProjet('camille-cp');
        foreach ([[NiveauAlerte::Orange, '2027-01-02'], [NiveauAlerte::Rouge, '2027-01-14'], [NiveauAlerte::Orange, '2027-01-15'], [NiveauAlerte::Rouge, '2027-01-01']] as $i => [$niveau, $date]) {
            $this->ouvrir($autre, $regles[$i], $niveau, $date);
        }

        $alertes = $this->alertes()->ouvertes(PerimetreProjets::deChefDeProjet('camille-cp'), new FiltreAlertes(), $this->maintenant, 5, 0);

        self::assertCount(5, $alertes);
        self::assertSame(8, $this->alertes()->compterOuvertes(PerimetreProjets::deChefDeProjet('camille-cp'), new FiltreAlertes(), $this->maintenant));
        self::assertSame(
            ['2027-01-01', '2027-01-03', '2027-01-12', '2027-01-14', '2027-01-02'],
            array_map(static fn($a): string => $a->ouverteLe->format('Y-m-d'), $alertes),
        );
        self::assertSame([NiveauAlerte::Rouge, NiveauAlerte::Rouge, NiveauAlerte::Rouge, NiveauAlerte::Rouge, NiveauAlerte::Orange], array_map(static fn($a): NiveauAlerte => $a->niveau, $alertes));
    }

    public function testLePerimetreLimiteLesAlertesAuxProjetsDuChefDeProjet(): void
    {
        $mien = $this->base->creerProjet('camille-cp');
        $autre = $this->base->creerProjet('alex-cp');
        $this->ouvrir($mien, 'derive_budget', NiveauAlerte::Rouge, '2027-01-03');
        $this->ouvrir($autre, 'derive_budget', NiveauAlerte::Rouge, '2027-01-03');

        self::assertCount(1, $this->alertes()->ouvertes(PerimetreProjets::deChefDeProjet('camille-cp'), new FiltreAlertes(), $this->maintenant, 50, 0));
        self::assertCount(2, $this->alertes()->ouvertes(PerimetreProjets::tous(), new FiltreAlertes(), $this->maintenant, 50, 0));
        self::assertSame([], $this->alertes()->ouvertes(PerimetreProjets::aucun(), new FiltreAlertes(), $this->maintenant, 50, 0));
    }

    public function testLesFiltresGraviteAncienneteEtProjet(): void
    {
        $a = $this->base->creerProjet('camille-cp');
        $b = $this->base->creerProjet('camille-cp');
        $this->ouvrir($a, 'derive_budget', NiveauAlerte::Rouge, '2026-12-01');
        $this->ouvrir($a, 'point_hebdo_manquant', NiveauAlerte::Orange, '2027-01-16');
        $this->ouvrir($b, 'derive_budget', NiveauAlerte::Orange, '2027-01-05');
        $perimetre = PerimetreProjets::deChefDeProjet('camille-cp');

        self::assertSame(1, $this->alertes()->compterOuvertes($perimetre, new FiltreAlertes(niveau: NiveauAlerte::Rouge), $this->maintenant));
        self::assertSame(2, $this->alertes()->compterOuvertes($perimetre, new FiltreAlertes(ancienneteMinJours: 7), $this->maintenant));
        self::assertSame(1, $this->alertes()->compterOuvertes($perimetre, new FiltreAlertes(ancienneteMinJours: 30), $this->maintenant));
        self::assertSame(2, $this->alertes()->compterOuvertes($perimetre, new FiltreAlertes(projetId: $a), $this->maintenant));
    }

    public function testUneAlerteCloseSortDesOuvertesEtApparaitDansLesCloses(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->ouvrir($projet, 'derive_budget', NiveauAlerte::Orange, '2027-01-04');
        $id = $this->alertes()->ouvertesDuProjet($projet)[0]->id;
        $this->alertes()->clore($id, new \DateTimeImmutable('2027-01-11T09:00:00+01:00'));
        $perimetre = PerimetreProjets::deChefDeProjet('camille-cp');

        self::assertSame(0, $this->alertes()->compterOuvertes($perimetre, new FiltreAlertes(), $this->maintenant));
        $closes = $this->alertes()->closes($perimetre, 10);
        self::assertCount(1, $closes);
        self::assertSame('2027-01-11', $closes[0]->closeLe?->format('Y-m-d'));
    }

    public function testUneAlerteSeRetrouveParSonIdentifiantAvecSonProjet(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->ouvrir($projet, 'derive_budget', NiveauAlerte::Rouge, '2027-01-04');
        $id = $this->alertes()->ouvertesDuProjet($projet)[0]->id;

        $vue = $this->alertes()->trouver($id);

        self::assertSame('camille-cp', $vue?->chefProjetCode());
        self::assertSame('Projet 1', $vue->projetNom);
        self::assertNull($this->alertes()->trouver('0194f1c2-ffff-7000-8000-000000000001'));
        self::assertNull($this->alertes()->trouver('pas-un-uuid'));
    }

    private function ouvrir(string $projet, string $regle, NiveauAlerte $niveau, string $date): void
    {
        $this->alertes()->ouvrir(new Alerte($this->alertes()->identifiantSuivant(), $projet, null, $regle, $niveau, new \DateTimeImmutable($date . 'T09:00:00+01:00'), '12.50', '10.00', 'pct', 'Détail.'));
    }

    private function alertes(): AlerteRepository
    {
        /** @var AlerteRepository */
        return self::getContainer()->get('test.' . AlerteRepository::class);
    }
}
