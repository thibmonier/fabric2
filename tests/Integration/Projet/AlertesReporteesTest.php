<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Application\Alertes\ListerAlertesHandler;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\EtatReport;
use App\Projet\Domain\FiltreAlertes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-054 CA-1 à CA-4 (PostgreSQL réel) : les reportées sont masquées de la liste, de l'accueil et du compte ; les accusées restent visibles, comptées et passent après ; le directeur voit tout.
final class AlertesReporteesTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseAlertes $base;
    private string $projet;
    private \DateTimeImmutable $maintenant;

    protected function setUp(): void
    {
        $connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($connexion))->creerProjet('camille-cp');
        $this->base = new BaseAlertes($connexion);
        // Mardi 5 janvier 2027, 10:00 à Paris.
        $this->maintenant = new \DateTimeImmutable('2027-01-05T10:00:00+01:00');
    }

    public function testUneAlerteReporteeDisparaitDeLaListeEtDuCompteJusquALaDate(): void
    {
        $this->base->ouvrir($this->projet, 'derive_budget', 'rouge', '2027-01-03');
        $reportee = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($reportee, '2027-01-12', NiveauAlerte::Orange);

        $ouvertes = $this->ouvertes($this->maintenant);

        self::assertSame(['derive_budget'], array_map(static fn($a): string => $a->regle, $ouvertes));
        self::assertSame(1, $this->alertes()->compterOuvertes($this->cp(), new FiltreAlertes(), $this->maintenant));
    }

    public function testLAlerteRevientLeJourDeLaDateDite(): void
    {
        $id = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($id, '2027-01-12', NiveauAlerte::Orange);

        self::assertCount(0, $this->ouvertes(new \DateTimeImmutable('2027-01-11T23:59:00+01:00')));
        $lejour = $this->ouvertes(new \DateTimeImmutable('2027-01-12T00:00:00+01:00'));
        self::assertSame([$id], array_map(static fn($a): string => $a->id, $lejour));
        self::assertSame(EtatReport::Echu, $lejour[0]->etatReport(new \DateTimeImmutable('2027-01-12T00:00:00+01:00')));
    }

    public function testUneAlerteAggraveeEstVisibleMemeAvantLaDate(): void
    {
        $id = $this->base->ouvrir($this->projet, 'derive_budget', 'orange', '2027-01-04');
        $this->reporter($id, '2027-01-20', NiveauAlerte::Orange);
        $this->alertes()->actualiser($id, NiveauAlerte::Rouge, '12.50', '10.00', 'Détail.');

        $ouvertes = $this->ouvertes($this->maintenant);

        self::assertCount(1, $ouvertes);
        self::assertSame(EtatReport::Aggrave, $ouvertes[0]->etatReport($this->maintenant));
    }

    public function testUneAlerteReportLeveParAggravationResteVisibleSiLeNiveauRedescend(): void
    {
        $id = $this->base->ouvrir($this->projet, 'derive_budget', 'orange', '2027-01-04');
        $this->reporter($id, '2027-01-20', NiveauAlerte::Orange);
        $this->alertes()->leverReportParAggravation($id, $this->maintenant);

        self::assertCount(1, $this->ouvertes($this->maintenant));
    }

    public function testLesAlertesReporteesSontLaListeDeLOngletReportees(): void
    {
        $this->base->ouvrir($this->projet, 'derive_budget', 'rouge', '2027-01-03');
        $reportee = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($reportee, '2027-01-12', NiveauAlerte::Orange);

        $seules = $this->alertes()->reportees($this->cp(), $this->maintenant);

        self::assertSame([$reportee], array_map(static fn($a): string => $a->id, $seules));
        self::assertSame('2027-01-12', $seules[0]->report?->jusquAu->format('Y-m-d'));
    }

    public function testUneAlerteAccuseeResteVisibleEtComptee(): void
    {
        $id = $this->base->ouvrir($this->projet, 'derive_budget', 'rouge', '2027-01-03');
        $this->alertes()->accuser($id, 'camille-cp', $this->maintenant);

        self::assertCount(1, $this->ouvertes($this->maintenant));
        self::assertSame(1, $this->alertes()->compterOuvertes($this->cp(), new FiltreAlertes(), $this->maintenant));
        self::assertSame('camille-cp', $this->ouvertes($this->maintenant)[0]->accuse?->par);
    }

    public function testLesAccuseesPassentApresLesNonAccuseesDeMemeGravite(): void
    {
        $ancienne = $this->base->ouvrir($this->projet, 'derive_budget', 'rouge', '2027-01-01');
        $recente = $this->base->ouvrir($this->projet, 'consomme_superieur_budget', 'rouge', '2027-01-04');
        $orange = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2026-12-30');
        $this->alertes()->accuser($ancienne, 'camille-cp', $this->maintenant);

        $ids = array_map(static fn($a): string => $a->id, $this->ouvertes($this->maintenant));

        // La gravité prime : une rouge accusée reste avant une orange non accusée.
        self::assertSame([$recente, $ancienne, $orange], $ids);
    }

    public function testLeDirecteurVoitToutReporteesComprises(): void
    {
        $reportee = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($reportee, '2027-01-12', NiveauAlerte::Orange);

        $liste = $this->lister(PerimetreProjets::tous());
        $accueil = $this->prioritaires(PerimetreProjets::tous());

        self::assertSame([$reportee], array_map(static fn($a): string => $a->alerte->id, $liste->ouvertes));
        self::assertSame(1, $liste->totalOuvertes);
        self::assertSame(1, $accueil->total);
        self::assertSame([], $liste->reportees);
    }

    public function testLeChefDeProjetVoitLOngletReporteesEtUneListeSansElles(): void
    {
        $this->base->ouvrir($this->projet, 'derive_budget', 'rouge', '2027-01-03');
        $reportee = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($reportee, '2027-01-12', NiveauAlerte::Orange);

        $liste = $this->lister($this->cp());
        $accueil = $this->prioritaires($this->cp());

        self::assertCount(1, $liste->ouvertes);
        self::assertSame(1, $liste->totalOuvertes);
        self::assertSame([$reportee], array_map(static fn($a): string => $a->alerte->id, $liste->reportees));
        self::assertSame([1, 1], [$accueil->total, \count($accueil->alertes)]);
    }

    public function testUneAlerteCloseReporteeFigureToujoursParmiLesCloses(): void
    {
        $id = $this->base->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2027-01-04');
        $this->reporter($id, '2027-01-12', NiveauAlerte::Orange);
        $this->alertes()->clore($id, $this->maintenant);

        self::assertCount(1, $this->lister($this->cp())->closes);
        self::assertSame([], $this->alertes()->reportees($this->cp(), $this->maintenant));
    }

    private function reporter(string $id, string $date, NiveauAlerte $niveau): void
    {
        $this->alertes()->reporter($id, new ReportAlerte(new \DateTimeImmutable($date), $niveau));
    }

    /** @return list<\App\Projet\Domain\AlerteVue> */
    private function ouvertes(\DateTimeImmutable $maintenant): array
    {
        return $this->alertes()->ouvertes($this->cp(), new FiltreAlertes(), $maintenant, 50, 0);
    }

    private function lister(PerimetreProjets $perimetre): \App\Projet\Application\Alertes\ListeAlertes
    {
        return (new ListerAlertesHandler($this->alertes(), $this->perimetre($perimetre), new HorlogeFixe($this->maintenant)))();
    }

    private function prioritaires(PerimetreProjets $perimetre): \App\Projet\Application\Alertes\AlertesPrioritaires
    {
        return (new AlertesPrioritairesHandler($this->alertes(), $this->perimetre($perimetre), new HorlogeFixe($this->maintenant)))();
    }

    private function perimetre(PerimetreProjets $perimetre): PerimetreCourant
    {
        return new class ($perimetre) implements PerimetreCourant {
            public function __construct(private readonly PerimetreProjets $perimetre) {}

            public function obtenir(): PerimetreProjets
            {
                return $this->perimetre;
            }
        };
    }

    private function cp(): PerimetreProjets
    {
        return PerimetreProjets::deChefDeProjet('camille-cp');
    }

    private function alertes(): AlerteRepository
    {
        /** @var AlerteRepository */
        return self::getContainer()->get('test.' . AlerteRepository::class);
    }
}
