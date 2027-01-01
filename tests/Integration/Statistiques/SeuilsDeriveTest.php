<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\SeuilDeriveRepository;
use App\Statistiques\Infrastructure\Doctrine\DbalSeuilDeriveRepository;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-057, ADR-012 : seuils de dérive (orange 5 %, rouge 10 %) lus dans la table `seuil` historisée.
final class SeuilsDeriveTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaMigrationSemeLesSeuilsDeLaMaquette(): void
    {
        $seuils = $this->repertoire()->seuils();

        self::assertSame(['5.00', '10.00'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    public function testUneVersionDejaValideRemplaceLaPrecedenteEtUneFuturNeSAppliquePas(): void
    {
        $this->poser('rouge', '8', '2026-06-01');
        $this->poser('orange', '3', '2999-01-01');

        $seuils = $this->repertoire()->seuils();

        self::assertSame(['5.00', '8.00'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    public function testSansLigneEnBaseLesValeursDeLaMaquetteSAppliquent(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle = 'derive_budget'");

        $seuils = $this->repertoire()->seuils();

        self::assertSame(['5.00', '10.00'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    private function repertoire(): SeuilDeriveRepository
    {
        return new DbalSeuilDeriveRepository($this->connexion(), new HorlogeFigee());
    }

    private function poser(string $niveau, string $valeur, string $depuis): void
    {
        $this->connexion()->executeStatement('INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES (\'derive_budget\', ?, ?, \'pct\', ?)', [$niveau, $valeur, $depuis]);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
