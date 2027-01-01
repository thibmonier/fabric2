<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Infrastructure\Doctrine\DbalCiblesBuRepository;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-020 : cibles de la BU lues dans la table `seuil` historisée, semées par migration, modifiables sans redéploiement.
final class CiblesBuTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaMigrationSemeLesCiblesDeLaMaquette(): void
    {
        $cibles = $this->cibles();

        self::assertSame('85.00', $cibles->taceMin?->enTexte());
        self::assertSame('240000.00', $cibles->caProduitMin?->enTexte());
        self::assertSame('320000.00', $cibles->caProduitMax?->enTexte());
    }

    public function testUneNouvelleVersionDejaValideRemplaceLaPrecedente(): void
    {
        $this->poser('tace_cible', '88', 'pct', '2026-06-01');
        $this->poser('ca_produit_max', '350000', 'eur', '2999-01-01');

        $cibles = $this->cibles();

        self::assertSame('88.00', $cibles->taceMin?->enTexte());
        self::assertSame('320000.00', $cibles->caProduitMax?->enTexte(), 'Une version qui n\'est pas encore valide ne s\'applique pas.');
    }

    public function testSansLigneEnBaseLeChiffreNAPasDeCible(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle IN ('tace_cible', 'ca_produit_min', 'ca_produit_max')");

        $cibles = $this->cibles();

        self::assertNull($cibles->taceMin);
        self::assertNull($cibles->caProduitMin);
        self::assertNull($cibles->caProduitMax);
    }

    public function testLesSeuilsDAlerteExistantsNeSontPasTouches(): void
    {
        self::assertSame(2, $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'derive_budget'"));
    }

    private function cibles(): CiblesBu
    {
        return (new DbalCiblesBuRepository($this->connexion(), new HorlogeFigee()))->cibles();
    }

    private function poser(string $regle, string $valeur, string $unite, string $depuis): void
    {
        $this->connexion()->executeStatement('INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES (?, \'cible\', ?, ?, ?)', [$regle, $valeur, $unite, $depuis]);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
