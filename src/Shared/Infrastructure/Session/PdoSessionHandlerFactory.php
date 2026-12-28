<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Session;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

// Sessions dans PostgreSQL, sur la base de Doctrine (donc la base de test en test). Connexion PDO distincte
// de celle de Doctrine : le verrou de session ne partage pas les transactions de l'application.
final class PdoSessionHandlerFactory
{
    public static function creer(Connection $connexion): PdoSessionHandler
    {
        /** @var array{host: string, port?: int, dbname: string, user: string, password: string} $parametres */
        $parametres = $connexion->getParams();

        $pdo = new \PDO(
            \sprintf('pgsql:host=%s;port=%d;dbname=%s', $parametres['host'], $parametres['port'] ?? 5432, $parametres['dbname']),
            $parametres['user'],
            $parametres['password'],
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION],
        );

        return new PdoSessionHandler($pdo, ['db_table' => 'sessions']);
    }
}
