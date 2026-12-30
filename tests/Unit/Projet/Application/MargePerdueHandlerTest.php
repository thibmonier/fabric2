<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Application\MargePerdue\MargePerdueHandler;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\StatutCalcule;
use App\Statistiques\Application\EcartMargeIndicateur;
use App\Statistiques\Application\IndicateurCalcule;
use App\Statistiques\Application\IndicateursProjet;
use PHPUnit\Framework\TestCase;

// Accueil du directeur, « Marge perdue à terminaison » : écart (marge vendue − marge à terminaison) × montant du contrat, cumulé sur les projets critiques.
final class MargePerdueHandlerTest extends TestCase
{
    public function testLaMargePerdueCumuleLEcartEnEurosDesProjetsCritiques(): void
    {
        $perdue = (new MargePerdueHandler())([
            $this->ligne('a', StatutCalcule::Rouge, '100000.00', '35.00', '25.00'),
            $this->ligne('b', StatutCalcule::Rouge, '200000.00', '30.00', '28.50'),
            $this->ligne('c', StatutCalcule::Orange, '100000.00', '30.00', '10.00'),
            $this->ligne('d', StatutCalcule::Vert, '100000.00', '30.00', '10.00'),
        ]);

        self::assertSame('13000.00', $perdue->euros);
        self::assertSame(2, $perdue->projets);
        self::assertSame(0, $perdue->exclus);
    }

    public function testUnProjetCritiqueSansMargeCalculableOuMasqueeEstExcluEtCompte(): void
    {
        $perdue = (new MargePerdueHandler())([
            $this->ligne('a', StatutCalcule::Rouge, '100000.00', '35.00', '25.00'),
            $this->ligne('b', StatutCalcule::Rouge, '100000.00', '35.00', null),
            $this->ligne('c', StatutCalcule::Rouge, null, '35.00', '25.00'),
        ]);

        self::assertSame('10000.00', $perdue->euros);
        self::assertSame([1, 2], [$perdue->projets, $perdue->exclus]);
    }

    public function testSansProjetCritiqueCalculableRienNEstChiffre(): void
    {
        self::assertNull((new MargePerdueHandler())([$this->ligne('a', StatutCalcule::Vert, '100000.00', '35.00', '25.00')])->euros);
        self::assertNull((new MargePerdueHandler())([$this->ligne('a', StatutCalcule::Rouge, '100000.00', '35.00', null)])->euros);
        self::assertNull((new MargePerdueHandler())([])->euros);
    }

    public function testUneMargeATerminaisonSuperieureALaMargeVendueNEstPasUnePerte(): void
    {
        self::assertSame('0.00', (new MargePerdueHandler())([$this->ligne('a', StatutCalcule::Rouge, '100000.00', '30.00', '40.00')])->euros);
    }

    private function ligne(string $id, StatutCalcule $sante, ?string $montant, ?string $vendue, ?string $terminaison): ProjetListe
    {
        $indicateurs = new IndicateursProjet(
            $id,
            new \DateTimeImmutable('2027-01-06'),
            '100.00',
            $montant,
            '100.00',
            null,
            new IndicateurCalcule('', [], null),
            new IndicateurCalcule('', [], null),
            null,
            new IndicateurCalcule('', [], null),
            new IndicateurCalcule('', ['montant_contrat' => $montant], $vendue),
            new IndicateurCalcule('', ['montant_contrat' => $montant], $terminaison),
            new EcartMargeIndicateur(null, 'inconnu', ''),
        );

        return new ProjetListe(new ProjetConsomme($id, strtoupper($id), 'Projet ' . $id, 'Client', 'forfait', 'camille-cp', '100.00'), $indicateurs, $sante);
    }
}
