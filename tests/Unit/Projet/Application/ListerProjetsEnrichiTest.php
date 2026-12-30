<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Acces\Domain\Role;
use App\Projet\Application\ListerProjets\ListerProjets;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Application\ProchainJalon\ProchainJalonHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\Jalon;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\StatutCalcule;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Application\TendancesAtterrissageHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\JalonsEnMemoire;
use App\Tests\Support\Projet\LectureEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use App\Tests\Support\Projet\SanteEnMemoire;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\CoutsEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use App\Tests\Support\Statistiques\TendancesEnMemoire;
use PHPUnit\Framework\TestCase;

// US-031 CA-1, CA-2, CA-4 : la liste porte les indicateurs de la fiche (même handler), triée par dérive, « non calculable » en dernier.
final class ListerProjetsEnrichiTest extends TestCase
{
    private SourceFaitsEnMemoire $source;
    private ContratsEnMemoire $contrats;
    private CoutsEnMemoire $couts;
    /** @var list<ProjetConsomme> */
    private array $projets = [];
    private ?LectureEnMemoire $lecture = null;
    private SanteEnMemoire $sante;
    private PointsHebdoEnMemoire $points;
    private TendancesEnMemoire $tendances;
    private JalonsEnMemoire $jalons;

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
        $this->couts = new CoutsEnMemoire();
        $this->sante = new SanteEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
        $this->tendances = new TendancesEnMemoire();
        $this->jalons = new JalonsEnMemoire();
        // Dérives : +12,50 % (a), +5,56 % (b), -0,50 % (c) ; d n'a aucun vendu : non calculable.
        $this->projet('a', 'Alpha', '214', '146', '320');
        $this->projet('b', 'Bravo', '96', '94', '180');
        $this->projet('c', 'Charlie', '268', '150', '420');
        $this->projet('d', 'Delta', '10', '5', '0');
    }

    public function testChaqueProjetPorteLesIndicateursDeLaFiche(): void
    {
        $liste = $this->handler()(new ListerProjets());

        self::assertSame('a', $liste[0]->projet->id);
        self::assertSame('320.00', $liste[0]->indicateurs->venduJours);
        self::assertSame('360.00', $liste[0]->indicateurs->atterrissage->valeur);
        self::assertSame('12.50', $liste[0]->indicateurs->derivePourcentage);
    }

    public function testLeTriParDefautEstLaDeriveDecroissanteAvecLesNonCalculablesALaFin(): void
    {
        self::assertSame(['a', 'b', 'c', 'd'], $this->ids($this->handler()(new ListerProjets())));
    }

    public function testLeTriCroissantGardeLesNonCalculablesALaFin(): void
    {
        self::assertSame(['c', 'b', 'a', 'd'], $this->ids($this->handler()(new ListerProjets(ColonneTri::Derive, false))));
    }

    public function testLeTriParNomEstFaitParLaLectureEtLOrdreEstConserve(): void
    {
        self::assertSame(['d', 'c', 'b', 'a'], $this->ids($this->handler()(new ListerProjets(ColonneTri::Nom, true))));
    }

    public function testLaRechercheEstTransmiseALaLecture(): void
    {
        $this->handler()(new ListerProjets(recherche: 'zéphyr'));

        self::assertSame('zéphyr', $this->lecture()->recherche);
    }

    public function testLaListeEstDemandeeAuPerimetreCourant(): void
    {
        $this->handler()(new ListerProjets(ColonneTri::Consomme, true));

        self::assertEquals(PerimetreProjets::deChefDeProjet('camille-cp'), $this->lecture()->perimetre);
        self::assertSame(ColonneTri::Consomme, $this->lecture()->tri);
        self::assertTrue($this->lecture()->descendant);
    }

    public function testUneMargeMasqueeResteMasqueeDansLaListe(): void
    {
        $this->couts->avec('a', new CoutConsomme(Quantite::depuis('1000'), 1));

        $liste = $this->handler(Role::ChefDeProjet)(new ListerProjets());

        self::assertNull($liste[0]->indicateurs->margeATerminaison->valeur);
        self::assertNotNull($liste[0]->indicateurs->margeATerminaison->raisonMasquage);
    }

    // US-016 CA-1 : la santé calculée accompagne chaque projet ; un projet jamais évalué n'est pas vert par défaut.
    public function testChaqueProjetPorteSaSanteCalculee(): void
    {
        $this->sante->sante = ['a' => StatutCalcule::Rouge, 'b' => StatutCalcule::Orange];

        $liste = $this->handler()(new ListerProjets());
        $parId = array_column(array_map(static fn(ProjetListe $l): array => [$l->projet->id, $l], $liste), 1, 0);

        self::assertSame(StatutCalcule::Rouge, $parId['a']->sante);
        self::assertSame(StatutCalcule::Orange, $parId['b']->sante);
        self::assertNull($parId['c']->sante);
    }

    public function testUnRougeSansPointDeLaSemaineRemonteSansAnalyseDuChefDeProjet(): void
    {
        $this->sante->sante = ['a' => StatutCalcule::Rouge, 'b' => StatutCalcule::Orange];

        $sans = $this->handler()(new ListerProjets())[0];

        self::assertSame('a', $sans->projet->id);
        self::assertTrue($sans->sansAnalyse);
    }

    public function testUnRougeAvecSonPointDeLaSemaineEstAnalyse(): void
    {
        $this->sante->sante = ['a' => StatutCalcule::Rouge];
        $this->points->points[] = $this->pointDeLaSemaine('a');

        self::assertFalse($this->handler()(new ListerProjets())[0]->sansAnalyse);
    }

    private function pointDeLaSemaine(string $projetId): \App\Projet\Domain\PointHebdo
    {
        $lundi = \App\Projet\Domain\PointHebdo::lundiDe((new HorlogeFixe())->maintenant());
        $cotations = \App\Projet\Domain\Cotations::depuis(array_map(static fn(\App\Projet\Domain\Axe $axe): \App\Projet\Domain\Cotation => \App\Projet\Domain\Cotation::depuis($axe->value, 'vert', 'stable'), \App\Projet\Domain\Axe::cases()));

        return new \App\Projet\Domain\PointHebdo('pt', $projetId, $lundi, null, \App\Projet\Domain\StatutGlobal::releve(\App\Projet\Domain\Statut::Rouge, \App\Projet\Domain\Statut::Rouge, null), $cotations, null, null, null, null, 'camille-cp', $lundi);
    }

    public function testChaqueProjetPorteSaTendanceSurHuitSemainesEtSonProchainJalon(): void
    {
        // Horloge fixe : lundi 28/12/2026.
        $this->tendances->avec('a', '2026-12-27', '355')->avec('a', '2026-12-28', '360');
        $this->jalons->avec(new Jalon('j1', 'a', 'Recette usager', new \DateTimeImmutable('2027-02-05'), null));

        $lignes = array_column(array_map(static fn(ProjetListe $l): array => [$l->projet->id, $l], ($this->handler())()), 1, 0);

        self::assertSame([null, null, null, null, null, null, '355.00', '360.00'], $lignes['a']->tendance);
        self::assertSame(array_fill(0, 8, null), $lignes['b']->tendance);
        self::assertSame('Recette usager', $lignes['a']->prochainJalon?->libelle);
        self::assertNull($lignes['b']->prochainJalon);
    }

    /**
     * @param list<ProjetListe> $liste
     *
     * @return list<string>
     */
    private function ids(array $liste): array
    {
        return array_map(static fn($ligne): string => $ligne->projet->id, $liste);
    }

    private function projet(string $id, string $nom, string $consomme, string $resteAFaire, string $vendu): void
    {
        $this->projets[] = new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', $consomme);
        $this->source->avec($id, new SommesFaits(Quantite::depuis($consomme), Quantite::depuis($resteAFaire)));
        $this->contrats->avec($id, new ContratProjet(Quantite::depuis($vendu), '100000', null, Quantite::depuis('70000'), Quantite::depuis('0')));
    }

    private function handler(Role $role = Role::Directeur): ListerProjetsHandler
    {
        $perimetre = new class implements PerimetreCourant {
            public function obtenir(): PerimetreProjets
            {
                return PerimetreProjets::deChefDeProjet('camille-cp');
            }
        };
        $indicateurs = new IndicateursProjetHandler(new RecalculerFaitsHandler($this->source, new FaitsEnMemoire()), $this->contrats, $this->couts, new MasquageEnMemoire($role), new HorlogeFixe(), '5.00');

        return new ListerProjetsHandler($this->lecture(), $perimetre, $indicateurs, $this->sante, $this->points, new HorlogeFixe(), new TendancesAtterrissageHandler($this->tendances, new HorlogeFixe()), new ProchainJalonHandler($this->jalons, new HorlogeFixe()));
    }

    private function lecture(): LectureEnMemoire
    {
        return $this->lecture ??= new LectureEnMemoire($this->projets);
    }
}
