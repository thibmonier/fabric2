<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdo;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Domain\Axe;
use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\Statut;
use App\Projet\Domain\Tendance;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\JalonsEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// US-012 : cotations enregistrées avec le point (CA-1), statut justifié (CA-2 à CA-4), rouge imposé (CA-5).
final class PointHebdoCotationsHandlerTest extends TestCase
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

    public function testLesQuatreCotationsSontEnregistreesAvecLePoint(): void
    {
        $point = $this->enregistrer('orange', null, ['delais' => ['vert', 'baisse'], 'budget' => ['orange', 'hausse']]);

        self::assertCount(4, $point->cotations->toutes());
        $budget = $point->cotations->de(Axe::Budget);
        self::assertSame([Statut::Orange, Tendance::Hausse], [$budget->niveau, $budget->tendance]);
        self::assertSame([$point], $this->points->points);
    }

    public function testStatutCoherentSansJustification(): void
    {
        $point = $this->enregistrer('vert', null);

        self::assertSame([Statut::Vert, Statut::Vert, null], [$point->statutGlobal->saisi, $point->statutGlobal->affiche, $point->statutGlobal->justification]);
    }

    public function testStatutPlusFavorableAvecJustificationEstEnregistre(): void
    {
        $point = $this->enregistrer('orange', 'Plan d\'action validé avec le client', ['delais' => ['rouge', 'baisse']]);

        self::assertSame(Statut::Orange, $point->statutGlobal->affiche);
        self::assertSame('Plan d\'action validé avec le client', $point->statutGlobal->justification);
    }

    public function testStatutPlusFavorableSansJustificationEstRefuseSurLeChampEtRienNEstEcrit(): void
    {
        try {
            $this->enregistrer('orange', null, ['delais' => ['rouge', 'baisse']]);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('justification', $erreur->champ);
        }
        self::assertSame([], $this->points->points);
    }

    public function testLeSeuilCritiqueImposeLeRougeAffiche(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('140.00', '5.00', '145.00', '135.00');

        $point = $this->enregistrer('vert', 'Révision du budget en cours');

        self::assertSame([Statut::Vert, Statut::Rouge], [$point->statutGlobal->saisi, $point->statutGlobal->affiche]);
    }

    public function testLeSeuilCritiqueSansJustificationRefuseUnStatutVert(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('140.00', '5.00', '145.00', '135.00');

        $this->expectException(PointHebdoInvalide::class);

        $this->enregistrer('vert', null);
    }

    public function testLeNouveauPointReprendLesCotationsEtLeStatutDeLaSemainePrecedente(): void
    {
        $this->enregistrer('orange', 'Reprise', ['perimetre_qualite' => ['orange', 'baisse'], 'delais' => ['rouge', 'stable']], new \DateTimeImmutable('2026-12-21 10:00'));

        $nouveau = (new PointHebdoNouveauHandler($this->points, $this->chiffres, $this->horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), new \App\Tests\Support\Projet\RisquesEnMemoire()))(new PointHebdoNouveau(self::PROJET));

        self::assertNotNull($nouveau->cotations);
        self::assertSame(Statut::Orange, $nouveau->statutGlobal);
        self::assertSame([Statut::Orange, Tendance::Baisse], [$nouveau->cotations->de(Axe::PerimetreQualite)->niveau, $nouveau->cotations->de(Axe::PerimetreQualite)->tendance]);
        self::assertFalse($nouveau->seuilCritique);
    }

    public function testLePremierPointNeReprendAucuneCotationEtSignaleLeSeuilCritique(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('140.00', '5.00', '145.00', '135.00');

        $nouveau = (new PointHebdoNouveauHandler($this->points, $this->chiffres, $this->horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), new \App\Tests\Support\Projet\RisquesEnMemoire()))(new PointHebdoNouveau(self::PROJET));

        self::assertNull($nouveau->cotations);
        self::assertNull($nouveau->statutGlobal);
        self::assertTrue($nouveau->seuilCritique);
    }

    public function testUnNiveauInconnuEstRefuseSurLeChampDeLAxe(): void
    {
        $cotations = $this->cotations(['budget' => ['violet', 'stable']]);

        try {
            (new EnregistrerPointHebdoHandler($this->points, $this->chiffres, $this->horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), $this->modifies))(new EnregistrerPointHebdo(self::PROJET, null, 'camille-cp', 'vert', null, $cotations));
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('cotations.budget.niveau', $erreur->champ);
        }
    }

    public function testUnStatutGlobalInconnuEstRefuse(): void
    {
        try {
            (new EnregistrerPointHebdoHandler($this->points, $this->chiffres, $this->horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), $this->modifies))(new EnregistrerPointHebdo(self::PROJET, null, 'camille-cp', 'bleu', null, $this->cotations([])));
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('statutGlobal', $erreur->champ);
        }
    }

    /** @param array<string, array{string, string}> $surcharges axe => [niveau, tendance] */
    private function enregistrer(string $statut, ?string $justification, array $surcharges = [], ?\DateTimeImmutable $instant = null): \App\Projet\Domain\PointHebdo
    {
        $horloge = new HorlogeFixe($instant ?? $this->horloge->instant);

        return (new EnregistrerPointHebdoHandler($this->points, $this->chiffres, $horloge, new JalonsEnMemoire(), new \App\Tests\Support\Projet\StatutCalculeDepuisChiffres($this->chiffres), $this->modifies))(new EnregistrerPointHebdo(self::PROJET, null, 'camille-cp', $statut, $justification, $this->cotations($surcharges)));
    }

    /**
     * @param array<string, array{string, string}> $surcharges axe => [niveau, tendance]
     *
     * @return list<CotationSaisie>
     */
    private function cotations(array $surcharges): array
    {
        return array_map(
            static fn(string $axe): CotationSaisie => new CotationSaisie($axe, $surcharges[$axe][0] ?? 'vert', $surcharges[$axe][1] ?? 'stable'),
            ['delais', 'perimetre_qualite', 'budget', 'relation_client'],
        );
    }
}
