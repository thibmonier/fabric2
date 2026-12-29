<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Integration\Application\ListerEchecs\ListerEchecsHandler;
use App\Projet\Application\EvaluerRegles\RecalculerProjetMessage;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-016 CA-5 : un recalcul en erreur est réessayé 3 fois, puis placé en file d'échec, visible pour l'écran Imports, sans alerte fausse.
final class RecalculEnEchecTest extends KernelTestCase
{
    use ResetDatabase;

    private const string PROJET_INCONNU = '0194f1c2-ffff-7000-8000-000000000001';

    public function testUnRecalculEnErreurEstReessayePuisPlaceEnFileDEchecSansAlerte(): void
    {
        $bus = self::getContainer()->get(MessageBusInterface::class);
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new RecalculerProjetMessage(self::PROJET_INCONNU));

        // 1 tentative + 3 réessais.
        $console = new CommandTester((new Application(self::bootKernel()))->find('messenger:consume'));
        $console->execute(['receivers' => ['async'], '--limit' => 4, '--no-reset' => true]);

        $lister = self::getContainer()->get('test.' . ListerEchecsHandler::class);
        self::assertInstanceOf(ListerEchecsHandler::class, $lister);
        $echecs = $lister();
        self::assertCount(1, $echecs);
        self::assertSame(self::PROJET_INCONNU, $echecs[0]->projetId);
        self::assertSame('RecalculerProjetMessage', $echecs[0]->type);
        self::assertStringNotContainsString(self::PROJET_INCONNU, $echecs[0]->motif);
        self::assertEquals(0, self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM alerte'));
    }
}
