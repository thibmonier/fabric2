<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Application\ControlerAlertes\ControlerAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use App\Projet\Infrastructure\Scheduler\ControlerAlertesPlanifieHandler;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-056 CA-1 (PostgreSQL réel) : l'heure du contrôle arrive, tous les projets sont évalués et une ligne est enregistrée avec le début, la fin, le nombre de projets et le résultat.
final class ControlerAlertesPlanifieTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeMessagePlanifieEvalueTousLesProjetsEtEnregistreUneLigne(): void
    {
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->creerProjet();
        $base->creerProjet();

        (self::getContainer()->get(ControlerAlertesPlanifieHandler::class))(new ControlerAlertes());

        $controle = self::getContainer()->get(ControlesAlertesRepository::class)->dernier();
        self::assertNotNull($controle);
        self::assertSame([ResultatControle::Reussi, 2, 0], [$controle->resultat, $controle->projetsEvalues, $controle->echecs]);
        self::assertSame('2026-12-16T10:00:00+01:00', $controle->demarreLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format(\DATE_ATOM));
    }

    public function testLeMessageDuPlanificateurPartDansLaFileAsynchrone(): void
    {
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new ControlerAlertes());

        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertCount(1, $transport->getSent());
    }
}
