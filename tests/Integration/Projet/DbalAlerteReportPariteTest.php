<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\EtatReport;
use App\Projet\Domain\FiltreAlertes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Sprint 8, audit technique : la règle « report actif » est écrite deux fois, en SQL (listes, filtre) et dans le domaine (`ReportAlerte::etatA`, affichage).
 * Ce test les fait répondre sur les mêmes cas limites : une divergence ferait différer l'écran, l'API et le détail.
 */
final class DbalAlerteReportPariteTest extends KernelTestCase
{
    use ResetDatabase;

    private const string JOUR = '2027-01-06';

    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
    }

    /** @return iterable<string, array{string, string, string, bool}> niveau de l'alerte, niveau au report, retour, report levé par une aggravation */
    public static function cas(): iterable
    {
        yield 'orange reportée, retour dans trois jours' => ['orange', 'orange', '2027-01-09', false];
        yield 'orange reportée, retour demain' => ['orange', 'orange', '2027-01-07', false];
        yield 'orange reportée, retour aujourd\'hui (échu le jour J)' => ['orange', 'orange', '2027-01-06', false];
        yield 'orange reportée, retour hier' => ['orange', 'orange', '2027-01-05', false];
        yield 'rouge reportée, retour dans trois jours' => ['rouge', 'rouge', '2027-01-09', false];
        yield 'aggravée de orange à rouge avant le retour' => ['rouge', 'orange', '2027-01-09', false];
        yield 'rétrogradée de rouge à orange avant le retour' => ['orange', 'rouge', '2027-01-09', false];
        yield 'report levé par une aggravation, retour futur' => ['orange', 'orange', '2027-01-09', true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('cas')]
    public function testLeFiltreSqlEtLeDomaineDonnentLeMemeEtatDuReport(string $niveau, string $niveauAuReport, string $retour, bool $leve): void
    {
        $id = $this->alerte($niveau, $niveauAuReport, $retour, $leve);
        $maintenant = new \DateTimeImmutable(self::JOUR . 'T10:00:00+01:00');

        $domaine = $this->vue($this->depot()->ouvertes(PerimetreProjets::tous(), new FiltreAlertes(avecReportees: true), $maintenant, 10, 0), $id)->etatReport($maintenant);
        $dansLesOuvertes = null !== $this->trouver($this->depot()->ouvertes(PerimetreProjets::tous(), new FiltreAlertes(), $maintenant, 10, 0), $id);
        $dansLesReportees = null !== $this->trouver($this->depot()->reportees(PerimetreProjets::tous(), $maintenant), $id);

        self::assertSame(EtatReport::Actif !== $domaine, $dansLesOuvertes, 'Les ouvertes excluent exactement les reports actifs.');
        self::assertSame(EtatReport::Actif === $domaine, $dansLesReportees, 'Les reportées listent exactement les reports actifs.');
    }

    private function alerte(string $niveau, string $niveauAuReport, string $retour, bool $leve): string
    {
        $projet = (new BaseProjets($this->connexion))->creerProjet();
        $id = (new BaseAlertes($this->connexion))->ouvrir($projet, 'derive_budget', $niveau, '2027-01-03');
        $this->depot()->reporter($id, new ReportAlerte(new \DateTimeImmutable($retour), NiveauAlerte::from($niveauAuReport)));
        if ($leve) {
            $this->depot()->leverReportParAggravation($id, new \DateTimeImmutable('2027-01-05T09:00:00+01:00'));
        }

        return $id;
    }

    private function depot(): AlerteRepository
    {
        return self::getContainer()->get(AlerteRepository::class);
    }

    /** @param list<AlerteVue> $vues */
    private function trouver(array $vues, string $id): ?AlerteVue
    {
        foreach ($vues as $vue) {
            if ($vue->id === $id) {
                return $vue;
            }
        }

        return null;
    }

    /** @param list<AlerteVue> $vues */
    private function vue(array $vues, string $id): AlerteVue
    {
        return $this->trouver($vues, $id) ?? throw new \LogicException('Alerte absente de la liste complète.');
    }
}
