<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use App\Projet\Application\ControlerAlertes\ControlerAlertesHandler;
use App\Projet\Application\ControlerAlertes\EtatControleAlertes;
use App\Projet\Application\ControlerAlertes\EtatControleAlertesHandler;
use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Projet\Application\EvaluerRegles\EvaluationProjet;
use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ResultatControle;
use App\Projet\Infrastructure\Scheduler\ControlerAlertesPlanifieHandler;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\ControlesEnMemoire;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use App\Tests\Support\Projet\JournalEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use App\Tests\Support\Projet\ResteAFaireEnMemoire;
use App\Tests\Support\Projet\SanteEnMemoire;
use App\Tests\Support\Projet\TransactionDirecte;
use PHPUnit\Framework\TestCase;

// US-056 : le contrôle évalue tous les projets (CA-1), un échec n'arrête pas les autres (CA-4) ; le retard de 24 h est constaté et journalisé (CA-2, CA-3).
final class ControlerAlertesHandlerTest extends TestCase
{
    private const string A = '0194f1c2-0001-7000-8000-00000000000a';
    private const string B = '0194f1c2-0001-7000-8000-00000000000b';
    private const string C = '0194f1c2-0001-7000-8000-00000000000c';

    private HorlogeFixe $horloge;
    private ControlesEnMemoire $controles;
    private EcheancesEnMemoire $base;
    private SanteEnMemoire $sante;
    private JournalEnMemoire $journal;

    protected function setUp(): void
    {
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-05T10:00:00+01:00'));
        $this->controles = new ControlesEnMemoire([self::A, self::B, self::C]);
        $this->base = new EcheancesEnMemoire();
        $this->sante = new SanteEnMemoire();
        $this->journal = new JournalEnMemoire();
    }

    public function testTousLesProjetsSontEvaluesEtLeControleEstEnregistre(): void
    {
        $controle = $this->controler(new ChiffresFixes());

        self::assertSame([ResultatControle::Reussi, 3, 0], [$controle->resultat, $controle->projetsEvalues, $controle->echecs]);
        self::assertEqualsCanonicalizing([self::A, self::B, self::C], array_keys($this->sante->sante));
        self::assertSame([$controle], $this->controles->controles);
        self::assertEquals(new \DateTimeImmutable('2027-01-05T10:00:00+01:00'), $controle->demarreLe);
    }

    public function testUnProjetEnEchecLaisseEvaluerLesAutresEtLeControleEstPartiel(): void
    {
        $controle = $this->controler($this->chiffresEnEchecPour(self::B));

        self::assertSame([ResultatControle::Partiel, 2, 1], [$controle->resultat, $controle->projetsEvalues, $controle->echecs]);
        self::assertEqualsCanonicalizing([self::A, self::C], array_keys($this->sante->sante));
        self::assertNull($this->controles->dernierReussi());
    }

    public function testTousLesProjetsEnEchecDonnentUnControleEnEchec(): void
    {
        $chiffres = new class implements ChiffresProjet {
            public function duProjet(string $projetId): ChiffresImportes
            {
                throw new \RuntimeException('Base indisponible.');
            }
        };

        $controle = $this->controler($chiffres);

        self::assertSame([ResultatControle::Echec, 0, 3], [$controle->resultat, $controle->projetsEvalues, $controle->echecs]);
    }

    public function testSansProjetLeControleEstReussiAZeroProjet(): void
    {
        $this->controles->projets = [];

        self::assertSame([ResultatControle::Reussi, 0], [$this->controler(new ChiffresFixes())->resultat, $this->controler(new ChiffresFixes())->projetsEvalues]);
    }

    public function testUnEchecEstJournaliseSansDonneePersonnelle(): void
    {
        $this->controler($this->chiffresEnEchecPour(self::B));

        // Seuls le projet et la classe de l'exception sortent : le message (« données de Camille ») ne traverse pas le port.
        self::assertSame([[self::B, \RuntimeException::class]], $this->journal->echecs);
    }

    public function testUnDernierControleReussiIlYA25HeuresEstEnRetardSansQueLaLectureJournalise(): void
    {
        $this->controles->enregistrer($this->controle('2027-01-04T09:00:00+01:00', ResultatControle::Reussi));

        $etat = $this->etat();

        self::assertTrue($etat->enRetard);
        self::assertSame(25, $etat->heuresDeRetard);
        self::assertSame([], $this->journal->retards, 'Lire l\'état (accueil, API) ne journalise pas : une ligne par affichage inonderait le journal.');
    }

    public function testLaTachePlanifieeJournaliseLeRetardUneFoisParDeclenchementPuisLanceLeControle(): void
    {
        $this->controles->enregistrer($this->controle('2027-01-04T09:00:00+01:00', ResultatControle::Reussi));

        $this->planifie();
        $this->etat();
        $this->etat();

        self::assertSame([25], $this->journal->retards);
    }

    public function testLaTachePlanifieeNeJournaliseRienQuandLeControleEstAJour(): void
    {
        $this->controles->enregistrer($this->controle('2027-01-05T08:00:00+01:00', ResultatControle::Reussi));

        $this->planifie();

        self::assertSame([], $this->journal->retards);
    }

    public function testUnDernierControleReussiIlYA2HeuresEstAJourSansJournal(): void
    {
        $this->controles->enregistrer($this->controle('2027-01-05T08:00:00+01:00', ResultatControle::Reussi));

        $etat = $this->etat();

        self::assertFalse($etat->enRetard);
        self::assertSame([], $this->journal->retards);
        self::assertSame('2027-01-05T08:00:00+01:00', $etat->dernier?->termineLe->format(\DATE_ATOM));
    }

    public function testUnControlePartielRecentNeCompteCommeReussiPourLaSurveillance(): void
    {
        $this->controles->enregistrer($this->controle('2027-01-04T08:00:00+01:00', ResultatControle::Reussi));
        $this->controles->enregistrer($this->controle('2027-01-05T09:00:00+01:00', ResultatControle::Partiel));

        $etat = $this->etat();

        self::assertTrue($etat->enRetard);
        self::assertSame(ResultatControle::Partiel, $etat->dernier?->resultat);
    }

    public function testAucunControleEnregistreEstEnRetardSansHeuresInventees(): void
    {
        $etat = $this->etat();

        self::assertTrue($etat->enRetard);
        self::assertNull($etat->dernier);
        self::assertNull($etat->heuresDeRetard);
        self::assertSame([], $this->journal->retards);
    }

    private function controler(ChiffresProjet $chiffres): ControleAlertes
    {
        $points = new PointsHebdoEnMemoire();
        $restes = new ResteAFaireEnMemoire();
        $evaluation = new EvaluationProjet($chiffres, $points, $restes, $this->base, $this->base, $this->horloge);
        $evaluer = new EvaluerReglesProjetHandler($evaluation, $this->base, new RecalculerEcheancesHandler($this->base, $this->base, $this->base, $this->horloge), $this->sante, new TransactionDirecte(), $this->horloge);

        return (new ControlerAlertesHandler($this->controles, $this->controles, $evaluer, $this->horloge, $this->journal))();
    }

    private function etat(): EtatControleAlertes
    {
        return (new EtatControleAlertesHandler($this->controles, $this->horloge))();
    }

    private function planifie(): void
    {
        $points = new PointsHebdoEnMemoire();
        $evaluation = new EvaluationProjet(new ChiffresFixes(), $points, new ResteAFaireEnMemoire(), $this->base, $this->base, $this->horloge);
        $evaluer = new EvaluerReglesProjetHandler($evaluation, $this->base, new RecalculerEcheancesHandler($this->base, $this->base, $this->base, $this->horloge), $this->sante, new TransactionDirecte(), $this->horloge);
        $controler = new ControlerAlertesHandler($this->controles, $this->controles, $evaluer, $this->horloge, $this->journal);

        (new ControlerAlertesPlanifieHandler($controler, new EtatControleAlertesHandler($this->controles, $this->horloge), $this->journal))(new ControlerAlertes());
    }

    private function chiffresEnEchecPour(string $projet): ChiffresProjet
    {
        return new class ($projet) implements ChiffresProjet {
            public function __construct(private readonly string $projet) {}

            public function duProjet(string $projetId): ChiffresImportes
            {
                return $projetId === $this->projet ? throw new \RuntimeException('secret : données de Camille.') : new ChiffresImportes('98.00', '12.50', '110.50', '135.00');
            }
        };
    }

    private function controle(string $termine, ResultatControle $resultat): ControleAlertes
    {
        $fin = new \DateTimeImmutable($termine);

        return new ControleAlertes($this->controles->identifiantSuivant(), $fin->modify('-5 seconds'), $fin, 3, ResultatControle::Reussi === $resultat ? 0 : 1, $resultat);
    }
}
