<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\SeuilsOccupationRepository;
use App\Statistiques\Infrastructure\Doctrine\DbalSeuilsOccupationRepository;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-046, ADR-012 : seuils d'occupation (80 % et 100 %) dans la table `seuil` historisée, modifiables sans redéploiement.
final class SeuilsOccupationTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaMigrationSemeLesSeuilsDeLaMaquette(): void
    {
        $seuils = $this->repertoire()->seuils();

        self::assertSame('80.00', $seuils->sousCharge->enTexte());
        self::assertSame('100.00', $seuils->surcharge->enTexte());
    }

    public function testUneVersionDejaValideRemplaceLaPrecedente(): void
    {
        $this->poser('occupation_sous_charge', '70', '2026-06-01');
        $this->poser('occupation_surcharge', '90', '2999-01-01');

        $seuils = $this->repertoire()->seuils();

        self::assertSame('70.00', $seuils->sousCharge->enTexte());
        self::assertSame('100.00', $seuils->surcharge->enTexte(), 'Une version pas encore valide ne s\'applique pas.');
    }

    public function testSansLigneEnBaseLesValeursDeLaMaquetteSAppliquent(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle IN ('occupation_sous_charge', 'occupation_surcharge')");

        $seuils = $this->repertoire()->seuils();

        self::assertSame(['80.00', '100.00'], [$seuils->sousCharge->enTexte(), $seuils->surcharge->enTexte()]);
    }

    public function testLesAutresSeuilsNeSontPasTouches(): void
    {
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'tace_cible'"));
    }

    private function repertoire(): SeuilsOccupationRepository
    {
        return new DbalSeuilsOccupationRepository($this->connexion(), new HorlogeFigee());
    }

    private function poser(string $regle, string $valeur, string $depuis): void
    {
        $this->connexion()->executeStatement('INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES (?, \'cible\', ?, \'pct\', ?)', [$regle, $valeur, $depuis]);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
