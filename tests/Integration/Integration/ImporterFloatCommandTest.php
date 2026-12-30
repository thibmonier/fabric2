<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Domain\AffectationsFloat;
use App\Integration\Infrastructure\Float\AffectationsFloatSimulees;
use App\Integration\Infrastructure\Float\SelecteurAffectationsFloat;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024 : lancement manuel `app:importer-float`, et choix réel/simulé par la configuration (jamais d'appel réel en test).
final class ImporterFloatCommandTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaCommandeCreeUnImportFloatEtLePlanifie(): void
    {
        $commande = $this->commande();
        $code = $commande->execute([]);

        self::assertSame(0, $code);
        self::assertStringContainsString('Import Float lancé', $commande->getDisplay());
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM import i JOIN source s ON s.id = i.source_id WHERE s.code = 'float_api' AND i.statut = 'recu'"));
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertInstanceOf(ImporterLot::class, $transport->getSent()[0]->getMessage());
    }

    public function testUnSecondLancementPendantUnImportEnCoursEchoueClairement(): void
    {
        $this->commande()->execute([]);
        $commande = $this->commande();

        self::assertSame(1, $commande->execute([]));
        self::assertStringContainsString('déjà en cours', $commande->getDisplay());
    }

    public function testSansJetonLAdaptateurSimuleEstUtilise(): void
    {
        $port = self::getContainer()->get(AffectationsFloat::class);

        self::assertInstanceOf(SelecteurAffectationsFloat::class, $port);
        self::assertNotSame([], iterator_to_array($port->allocations(), false), 'Le jeu simulé répond sans réseau.');
        self::assertInstanceOf(AffectationsFloatSimulees::class, self::getContainer()->get(AffectationsFloatSimulees::class));
    }

    private function commande(): CommandTester
    {
        $application = new Application(self::bootKernel());

        return new CommandTester($application->find('app:importer-float'));
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
