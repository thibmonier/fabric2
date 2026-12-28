<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Acces\Domain\Role;
use App\Projet\Application\ListerProjets\ListerProjets;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\LectureEnMemoire;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\CoutsEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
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

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
        $this->couts = new CoutsEnMemoire();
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

    /** @param list<ProjetListe> $liste @return list<string> */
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

        return new ListerProjetsHandler($this->lecture(), $perimetre, $indicateurs);
    }

    private function lecture(): LectureEnMemoire
    {
        return $this->lecture ??= new LectureEnMemoire($this->projets);
    }
}
