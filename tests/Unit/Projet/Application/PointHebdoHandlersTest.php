<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdo;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\ListerPointsHebdo\ListerPointsHebdoHandler;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\JalonsEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// US-011 : préremplissage (CA-1, CA-2), création et doublon de semaine (CA-4).
final class PointHebdoHandlersTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private PointsHebdoEnMemoire $points;
    private \App\Tests\Support\Projet\ProjetsModifiesEnMemoire $modifies;
    private ChiffresFixes $chiffres;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->modifies = new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
        $this->chiffres = new ChiffresFixes();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-30T10:00:00+01:00'));
    }

    public function testLePremierPointNePrerempliQueLesChiffresImportes(): void
    {
        $nouveau = $this->nouveau();

        self::assertEquals(new \DateTimeImmutable('2026-12-28'), $nouveau->semaine);
        self::assertNull($nouveau->precedent);
        self::assertNull($nouveau->existant);
        self::assertSame('98.00', $nouveau->chiffres->consomme);
        self::assertSame('12.50', $nouveau->chiffres->resteAFaire);
        self::assertSame('110.50', $nouveau->chiffres->atterrissage);
    }

    public function testLeNouveauPointReprendLesValeursDeLaSemainePrecedenteEtLesChiffresDuJour(): void
    {
        $this->enregistrer('Livraison du lot 1 validée', new \DateTimeImmutable('2026-12-21 10:00'));
        $this->chiffres->chiffres = new \App\Projet\Domain\ChiffresImportes('104.00', '6.00', '110.00', '135.00');

        $nouveau = $this->nouveau();

        self::assertNotNull($nouveau->precedent);
        self::assertSame('Livraison du lot 1 validée', $nouveau->precedent->synthese);
        self::assertEquals(new \DateTimeImmutable('2026-12-21'), $nouveau->precedent->semaine);
        self::assertSame('104.00', $nouveau->chiffres->consomme);
    }

    public function testLePointDeLaSemaineDejaEnregistreEstProposeAuPrerempli(): void
    {
        $point = $this->enregistrer('Déjà fait');

        self::assertSame($point, $this->nouveau()->existant);
    }

    public function testLEnregistrementFigeLesChiffresLAuteurEtLaSemaineDuLundi(): void
    {
        $point = $this->enregistrer('  Tout va bien  ');

        self::assertEquals(new \DateTimeImmutable('2026-12-28'), $point->semaine);
        self::assertSame('Tout va bien', $point->synthese);
        self::assertSame('camille-cp', $point->saisiPar);
        self::assertSame(self::PROJET, $point->projetId);
        self::assertSame(['98.00', '12.50', '110.50'], [$point->consommeJours, $point->resteAFaireJours, $point->atterrissageJours]);
        self::assertEquals($this->horloge->instant, $point->saisiLe);
        self::assertSame([$point], $this->points->points);
    }

    // US-016 : l'enregistrement d'un point demande le recalcul du projet (le point manquant se ferme).
    public function testLEnregistrementDemandeLeRecalculDuProjet(): void
    {
        $this->enregistrer('Synthèse');

        self::assertSame([self::PROJET], $this->modifies->projets);
    }

    public function testUneSyntheseVideNEstPasConservee(): void
    {
        self::assertNull($this->enregistrer('   ')->synthese);
        self::assertNull((new EnregistrerPointHebdoHandler($this->points, $this->chiffres, new HorlogeFixe(new \DateTimeImmutable('2026-12-14T10:00:00+01:00')), new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), $this->modifies))(self::commande(null))->synthese);
    }

    public function testUnSecondPointDeLaMemeSemaineEstRefuseEtLePointExistantProposeSansRienEcrire(): void
    {
        $premier = $this->enregistrer('Premier');

        try {
            $this->enregistrer('Second');
            self::fail('Le doublon doit être refusé.');
        } catch (PointHebdoDejaEnregistre $erreur) {
            self::assertSame($premier, $erreur->existant);
        }
        self::assertCount(1, $this->points->points);
    }

    public function testUneSyntheseTropLongueEstRefuseeSurLeChamp(): void
    {
        try {
            $this->enregistrer(str_repeat('a', EnregistrerPointHebdoHandler::SYNTHESE_MAX + 1));
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('synthese', $erreur->champ);
        }
        self::assertSame([], $this->points->points);
    }

    public function testLHistoriqueListeLesPointsDuProjetLePlusRecentEnPremier(): void
    {
        $ancien = $this->enregistrer('Ancien', new \DateTimeImmutable('2026-12-14 10:00'));
        $recent = $this->enregistrer('Récent');

        self::assertSame([$recent, $ancien], (new ListerPointsHebdoHandler($this->points))(self::PROJET));
        self::assertSame([], (new ListerPointsHebdoHandler($this->points))('autre'));
    }

    /** Une commande complète : quatre axes verts et un statut global vert (sans justification). */
    public static function commande(?string $synthese, ?int $confianceJalon = null, ?string $dateJalon = null): EnregistrerPointHebdo
    {
        $cotations = array_map(static fn(string $axe): CotationSaisie => new CotationSaisie($axe, 'vert', 'stable'), ['delais', 'perimetre_qualite', 'budget', 'relation_client']);

        return new EnregistrerPointHebdo(self::PROJET, $synthese, 'camille-cp', 'vert', null, $cotations, $confianceJalon, $dateJalon);
    }

    private function nouveau(): \App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli
    {
        return (new PointHebdoNouveauHandler($this->points, $this->chiffres, $this->horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), new \App\Tests\Support\Projet\RisquesEnMemoire()))(new PointHebdoNouveau(self::PROJET));
    }

    private function enregistrer(?string $synthese, ?\DateTimeImmutable $instant = null): \App\Projet\Domain\PointHebdo
    {
        $horloge = new HorlogeFixe($instant ?? $this->horloge->instant);

        return (new EnregistrerPointHebdoHandler($this->points, $this->chiffres, $horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), $this->modifies))(self::commande($synthese));
    }
}
