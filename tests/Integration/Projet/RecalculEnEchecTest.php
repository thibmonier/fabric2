<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Integration\Application\ListerEchecs\ListerEchecsHandler;
use App\Projet\Application\EvaluerRegles\RecalculerProjetMessage;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Worker;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-016 CA-5 : un recalcul en erreur est réessayé 3 fois, puis placé en file d'échec, visible pour l'écran Imports, sans alerte fausse.
final class RecalculEnEchecTest extends KernelTestCase
{
    use ResetDatabase;

    private const string PROJET_INCONNU = '0194f1c2-ffff-7000-8000-000000000001';

    public function testUnRecalculEnErreurEstReessayePuisPlaceEnFileDEchecSansAlerte(): void
    {
        self::bootKernel();
        $conteneur = self::getContainer();
        $bus = $conteneur->get(MessageBusInterface::class);
        $transport = $conteneur->get('test.messenger.transport.async');
        $evenements = $conteneur->get('event_dispatcher');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertInstanceOf(EventDispatcherInterface::class, $evenements);
        $bus->dispatch(new RecalculerProjetMessage(self::PROJET_INCONNU));

        // Comme « messenger:consume » : réessais par les écouteurs de Messenger (avec leur délai), arrêt dès que le message est en file d'échec (1 + 3 réessais, soit 7 s de délais).
        $debut = time();
        $evenements->addListener(WorkerRunningEvent::class, static function (WorkerRunningEvent $e) use ($conteneur, $debut): void {
            ('0' !== (string) $conteneur->get(Connection::class)->fetchOne("SELECT COUNT(*) FROM messenger_messages WHERE queue_name = 'failed'") || time() - $debut > 20) && $e->getWorker()->stop();
        });
        (new Worker(['async' => $transport], $bus, $evenements))->run(['sleep' => 200000]);

        $lister = $conteneur->get('test.' . ListerEchecsHandler::class);
        self::assertInstanceOf(ListerEchecsHandler::class, $lister);
        $echecs = $lister();
        self::assertCount(1, $echecs);
        self::assertSame(self::PROJET_INCONNU, $echecs[0]->projetId);
        self::assertSame('RecalculerProjetMessage', $echecs[0]->type);
        self::assertStringNotContainsString(self::PROJET_INCONNU, $echecs[0]->motif);
        self::assertStringContainsString('ProjetIntrouvable', $echecs[0]->motif);
        self::assertEquals(0, $conteneur->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM alerte'));
    }
}
