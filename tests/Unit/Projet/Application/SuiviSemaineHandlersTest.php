<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\SuiviSemaine\FactureSurContratHandler;
use App\Projet\Application\SuiviSemaine\TempsSaisisSemaineHandler;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\StatutEcheance;
use App\Projet\Domain\TempsSemaineLecture;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use PHPUnit\Framework\TestCase;

// Accueil du chef de projet : « Facturé sur contrat » (échéancier) et « Temps saisis » (temps contre jours affectés, semaine précédente). Horloge : lundi 28/12/2026.
final class SuiviSemaineHandlersTest extends TestCase
{
    public function testLeFactureEstLaPartDuContratDejaFacturee(): void
    {
        $echeances = (new EcheancesEnMemoire())->avec(
            $this->echeance('e1', 'a', '30000.00', StatutEcheance::Facturee),
            $this->echeance('e2', 'a', '20000.00', StatutEcheance::Encaissee),
            $this->echeance('e3', 'a', '50000.00', StatutEcheance::AFacturer),
            $this->echeance('e4', 'b', '10000.00', StatutEcheance::Prevue),
        );

        $facture = (new FactureSurContratHandler($echeances))(['a' => '100000.00', 'b' => '60000.00', 'c' => null]);

        self::assertSame('50000.00', $facture->facture);
        self::assertSame('160000.00', $facture->contrat);
        self::assertSame(31, $facture->pourcentage);
    }

    public function testSansEcheanceSaisieOuSansContratLeFactureNEstPasCalcule(): void
    {
        $handler = new FactureSurContratHandler(new EcheancesEnMemoire());

        self::assertNull($handler(['a' => '100000.00'])->pourcentage);
        self::assertNull($handler(['a' => null])->pourcentage);
        self::assertNull($handler([])->pourcentage);
    }

    public function testUneEcheanceSansContratConnuNeFaussePasLePourcentage(): void
    {
        $echeances = (new EcheancesEnMemoire())->avec($this->echeance('e1', 'a', '30000.00', StatutEcheance::Facturee), $this->echeance('e2', 'b', '99999.00', StatutEcheance::Facturee));

        $facture = (new FactureSurContratHandler($echeances))(['a' => '60000.00', 'b' => null]);

        self::assertSame('30000.00', $facture->facture);
        self::assertSame(50, $facture->pourcentage);
    }

    public function testLesTempsSaisisSontComparesAuxJoursAffectesDeLaSemainePrecedente(): void
    {
        $lecture = $this->lecture(['a' => ['saisis' => '18.00', 'attendus' => '20.00'], 'b' => ['saisis' => '20.00', 'attendus' => '20.00']]);

        $temps = (new TempsSaisisSemaineHandler($lecture, new HorlogeFixe()))([$this->projet('a', 'Alpha'), $this->projet('b', 'Bravo')]);

        self::assertSame('2026-12-21', $lecture->lundi?->format('Y-m-d'));
        self::assertSame(52, $temps->semaine);
        self::assertSame('38.00', $temps->saisis);
        self::assertSame('40.00', $temps->attendus);
        self::assertSame('2.00', $temps->manquants);
        self::assertSame('Alpha', $temps->projetLePlusEnRetard);
    }

    public function testSansJourAffecteLaCarteNAPasDeValeur(): void
    {
        $temps = (new TempsSaisisSemaineHandler($this->lecture(['a' => ['saisis' => '3.00', 'attendus' => '0.00']]), new HorlogeFixe()))([$this->projet('a', 'Alpha')]);

        self::assertNull($temps->attendus);
        self::assertNull($temps->manquants);
    }

    public function testDesTempsAuDelaDeLAttenduNeFontPasDeJoursManquants(): void
    {
        $temps = (new TempsSaisisSemaineHandler($this->lecture(['a' => ['saisis' => '6.00', 'attendus' => '5.00']]), new HorlogeFixe()))([$this->projet('a', 'Alpha')]);

        self::assertSame('0.00', $temps->manquants);
        self::assertNull($temps->projetLePlusEnRetard);
    }

    private function echeance(string $id, string $projet, string $montant, StatutEcheance $statut): Echeance
    {
        return new Echeance($id, $projet, 'Jalon', new \DateTimeImmutable('2026-12-01'), $montant, $statut, $statut->estFacture() ? new \DateTimeImmutable('2026-12-02') : null);
    }

    private function projet(string $id, string $nom): ProjetConsomme
    {
        return new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', '10.00');
    }

    /** @param array<string, array{saisis: string, attendus: string}> $lignes */
    private function lecture(array $lignes): TempsSemaineLecture
    {
        return new class ($lignes) implements TempsSemaineLecture {
            public ?\DateTimeImmutable $lundi = null;

            /** @param array<string, array{saisis: string, attendus: string}> $lignes */
            public function __construct(private readonly array $lignes) {}

            public function parProjet(array $projetIds, \DateTimeImmutable $lundi): array
            {
                $this->lundi = $lundi;

                return array_intersect_key($this->lignes, array_flip($projetIds));
            }
        };
    }
}
