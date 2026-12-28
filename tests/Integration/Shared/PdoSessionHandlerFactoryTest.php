<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use App\Shared\Infrastructure\Session\PdoSessionHandlerFactory;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

// Sessions réellement stockées dans PostgreSQL : écriture, lecture, expiration d'inactivité et destruction.
final class PdoSessionHandlerFactoryTest extends KernelTestCase
{
    private Connection $connexion;

    protected function setUp(): void
    {
        $connexion = self::getContainer()->get('doctrine.dbal.default_connection');
        $this->connexion = $connexion;
        $this->connexion->executeStatement('DELETE FROM sessions');
    }

    public function testLaSessionEstEcriteLuePuisDetruiteDansPostgresql(): void
    {
        $this->ecrire('abc123', 'donnees');
        self::assertSame(1, $this->compter('abc123'));

        $lecture = $this->ouvrir();
        self::assertSame('donnees', $lecture->read('abc123'));
        $lecture->destroy('abc123');
        $lecture->close();

        self::assertSame(0, $this->compter('abc123'));
    }

    public function testUneSessionInactiveDepuisPlusDeLaDureeEstConsidereeExpiree(): void
    {
        $this->ecrire('vieille', 'donnees');
        // sess_lifetime est l'instant d'expiration : on le recule d'une heure (> 30 min d'inactivité).
        $this->connexion->executeStatement('UPDATE sessions SET sess_lifetime = sess_lifetime - 3600');

        $relecture = $this->ouvrir();

        self::assertSame('', $relecture->read('vieille'));
        $relecture->close();
    }

    private function compter(string $id): int
    {
        $total = $this->connexion->fetchOne('SELECT COUNT(*) FROM sessions WHERE sess_id = ?', [$id]);

        return \is_int($total) ? $total : 0;
    }

    private function ouvrir(): PdoSessionHandler
    {
        $gestionnaire = PdoSessionHandlerFactory::creer($this->connexion);
        $gestionnaire->open('', 'FABRIQUE_SESSION');

        return $gestionnaire;
    }

    private function ecrire(string $id, string $donnees): void
    {
        $gestionnaire = $this->ouvrir();
        $gestionnaire->read($id);
        $gestionnaire->write($id, $donnees);
        $gestionnaire->close();
    }
}
