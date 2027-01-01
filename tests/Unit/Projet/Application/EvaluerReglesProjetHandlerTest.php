<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Projet\Application\EvaluerRegles\EvaluationProjet;
use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use App\Projet\Domain\Alerte;
use App\Projet\Domain\Axe;
use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutEcheance;
use App\Projet\Domain\StatutGlobal;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use App\Tests\Support\Projet\ResteAFaireEnMemoire;
use App\Tests\Support\Projet\SanteEnMemoire;
use App\Tests\Support\Projet\TransactionDirecte;
use PHPUnit\Framework\TestCase;

// US-016 : le recalcul d'un projet ouvre, fait évoluer et clôt ses alertes (CA-1 à CA-3), sans doublon au rejeu, sans alerte fausse en cas d'échec (CA-5).
final class EvaluerReglesProjetHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private EcheancesEnMemoire $base;
    private ChiffresFixes $chiffres;
    private PointsHebdoEnMemoire $points;
    private ResteAFaireEnMemoire $restes;
    private SanteEnMemoire $sante;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = new EcheancesEnMemoire();
        $this->chiffres = new ChiffresFixes(new ChiffresImportes('98.00', '12.50', '110.50', '135.00'));
        $this->points = new PointsHebdoEnMemoire();
        $this->restes = (new ResteAFaireEnMemoire())->avecLot('lot-1', self::PROJET);
        $this->sante = new SanteEnMemoire();
        // Mercredi 20 janvier 2027 : la semaine commence le lundi 18.
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-20T10:00:00+01:00'));
    }

    public function testUnProjetSansSeuilFranchiResteVertSansAlerte(): void
    {
        self::assertSame(Statut::Vert, $this->recalculer());
        self::assertSame([], $this->base->alertes);
        self::assertSame(Statut::Vert, $this->sante->sante[self::PROJET]);
    }

    public function testUneDeriveDe6PourCentOuvreUneAlerteOrange(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');

        self::assertSame(Statut::Orange, $this->recalculer());

        $alerte = $this->premiereAlerte();
        self::assertSame(['derive_budget', NiveauAlerte::Orange, '6.00', '5.00', 'pct'], [$alerte->regle, $alerte->niveau, $alerte->valeur, $alerte->seuil, $alerte->unite]);
        self::assertNull($alerte->echeanceId);
        self::assertSame(Statut::Orange, $this->sante->sante[self::PROJET]);
    }

    public function testUnConsommeAuDessusDuBudgetPasseLeProjetEnRouge(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('321.00', '0.00', '321.00', '320.00');

        self::assertSame(Statut::Rouge, $this->recalculer());

        self::assertContains('consomme_superieur_budget', array_map(static fn($a): string => $a->regle, $this->base->alertes));
        self::assertSame(Statut::Rouge, $this->sante->sante[self::PROJET]);
    }

    public function testRejouerLeRecalculNeCreePasDeDoublon(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('321.00', '0.00', '321.00', '320.00');

        $this->recalculer();
        $ouvertes = $this->base->alertes;
        $this->recalculer();

        self::assertEquals($ouvertes, $this->base->alertes);
        self::assertSame([], $this->base->closes);
    }

    public function testLeNiveauMonteSansRouvrirLAlerte(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->recalculer();
        $id = (string) array_key_first($this->base->alertes);

        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '360.00', '320.00');
        $this->recalculer();

        self::assertSame([$id], array_keys($this->base->alertes));
        self::assertSame(NiveauAlerte::Rouge, $this->base->alertes[$id]->niveau);
        self::assertSame('12.50', $this->base->alertes[$id]->valeur);
    }

    public function testUneAggravationLeveLeReportEtLaisseLAlerteOuverte(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->recalculer();
        $id = (string) array_key_first($this->base->alertes);
        $this->base->alertes[$id] = $this->base->alertes[$id]->reporter(new \DateTimeImmutable('2027-01-29'), $this->horloge->maintenant());

        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '360.00', '320.00');
        $this->recalculer();

        $alerte = $this->base->alertes[$id];
        self::assertSame(NiveauAlerte::Rouge, $alerte->niveau);
        self::assertEquals($this->horloge->maintenant(), $alerte->report?->leveLe);
        self::assertFalse($alerte->reportActifA($this->horloge->maintenant()));
    }

    public function testUnRecalculSansAggravationGardeLeReport(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->recalculer();
        $id = (string) array_key_first($this->base->alertes);
        $this->base->alertes[$id] = $this->base->alertes[$id]->reporter(new \DateTimeImmutable('2027-01-29'), $this->horloge->maintenant());

        $this->recalculer();

        self::assertNull($this->base->alertes[$id]->report?->leveLe);
        self::assertTrue($this->base->alertes[$id]->reportActifA($this->horloge->maintenant()));
    }

    public function testUneAlerteAccuseeResteAccuseeApresUnRecalcul(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->recalculer();
        $id = (string) array_key_first($this->base->alertes);
        $this->base->alertes[$id] = $this->base->alertes[$id]->accuser('camille-cp', $this->horloge->maintenant());

        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '360.00', '320.00');
        $this->recalculer();

        self::assertSame('camille-cp', $this->base->alertes[$id]->accuse?->par);
    }

    public function testUneAlerteSeFermeQuandLaCauseDisparait(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->recalculer();
        $id = (string) array_key_first($this->base->alertes);

        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '320.00', '320.00');

        self::assertSame(Statut::Vert, $this->recalculer());
        self::assertSame([], $this->base->alertes);
        self::assertSame([$id], $this->base->closes);
        self::assertSame(Statut::Vert, $this->sante->sante[self::PROJET]);
    }

    public function testUneEcheanceEnRetardEtLaDeriveCohabitent(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('96.00', '12.00', '339.20', '320.00');
        $this->base->avec(new Echeance('e1', self::PROJET, 'Revue', new \DateTimeImmutable('2027-01-12'), '14400.00', StatutEcheance::AFacturer, null));

        self::assertSame(Statut::Orange, $this->recalculer());

        self::assertEqualsCanonicalizing(['derive_budget', 'echeance_non_facturee'], array_map(static fn($a): string => $a->regle, array_values($this->base->alertes)));
    }

    public function testSansDonneeDeReferenceAucuneAlerteNEstOuverte(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('0.00', null, null, null);

        self::assertSame(Statut::Vert, $this->recalculer());
        self::assertSame([], $this->base->alertes);
    }

    public function testLePointDeLaSemaineManqueApresLeJeudiSeulementPourUnProjetSuivi(): void
    {
        $this->points->points[] = $this->point(new \DateTimeImmutable('2027-01-11'));

        $this->horloge->instant = new \DateTimeImmutable('2027-01-20T10:00:00+01:00');
        $this->recalculer();
        self::assertSame([], $this->base->alertes);

        $this->horloge->instant = new \DateTimeImmutable('2027-01-21T10:00:00+01:00');
        self::assertSame(Statut::Orange, $this->recalculer());
        self::assertSame('point_hebdo_manquant', $this->premiereAlerte()->regle);

        // Le point de la semaine est saisi : l'alerte se ferme d'elle-même.
        $this->points->points[] = $this->point(new \DateTimeImmutable('2027-01-18'));
        self::assertSame(Statut::Vert, $this->recalculer());
        self::assertSame([], $this->base->alertes);
    }

    public function testUnResteAFaireSaisiIlYA20JoursEstNonActualise(): void
    {
        $this->restes->ajouter(new ResteAFaire('r1', 'lot-1', null, '10.00', null, 'camille-cp', new \DateTimeImmutable('2026-12-31T09:00:00+01:00')));

        self::assertSame(Statut::Orange, $this->recalculer());
        $alerte = $this->premiereAlerte();
        self::assertSame(['reste_a_faire_ancien', '20.00'], [$alerte->regle, $alerte->valeur]);
    }

    public function testUneLectureEnEchecNeLaisseAucuneAlerteNiSante(): void
    {
        $echec = new class implements ChiffresProjet {
            public function duProjet(string $projetId): ChiffresImportes
            {
                throw new \RuntimeException('Base indisponible');
            }
        };

        try {
            $this->handler($echec)(self::PROJET);
            self::fail('L\'erreur doit remonter pour que Messenger réessaie.');
        } catch (\RuntimeException) {
            self::assertSame([], $this->base->alertes);
            self::assertSame(0, $this->sante->ecritures);
        }
    }

    private function premiereAlerte(): Alerte
    {
        $alertes = array_values($this->base->alertes);
        self::assertNotEmpty($alertes);

        return $alertes[0];
    }

    private function recalculer(): Statut
    {
        return $this->handler($this->chiffres)(self::PROJET);
    }

    private function handler(ChiffresProjet $chiffres): EvaluerReglesProjetHandler
    {
        $evaluation = new EvaluationProjet($chiffres, $this->points, $this->restes, $this->base, $this->base, $this->horloge);

        return new EvaluerReglesProjetHandler($evaluation, $this->base, new RecalculerEcheancesHandler($this->base, $this->base, $this->base, $this->horloge), $this->sante, new TransactionDirecte(), $this->horloge);
    }

    private function point(\DateTimeImmutable $semaine): PointHebdo
    {
        $id = \sprintf('0194f1c2-0004-7000-8000-%012d', \count($this->points->points) + 1);

        $cotations = Cotations::depuis(array_map(static fn(Axe $axe): Cotation => Cotation::depuis($axe->value, 'vert', 'stable'), Axe::cases()));

        return new PointHebdo($id, self::PROJET, $semaine, null, StatutGlobal::releve(Statut::Vert, Statut::Vert, null), $cotations, null, '10.00', null, null, 'camille-cp', $semaine);
    }
}
