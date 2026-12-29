<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// TASK-195 : sur une base migrée, le schéma vu par Doctrine ne contient que les tables ORM ; une table DBAL non déclarée par son dépôt
// serait proposée à la suppression par doctrine:migrations:diff (messenger_messages : table du transport Doctrine, gérée par Messenger).
final class SchemaDbalTest extends KernelTestCase
{
    public function testLeSchemaVuParDoctrineNeContientQueLesTablesOrm(): void
    {
        $conteneur = self::getContainer();
        $em = $conteneur->get(EntityManagerInterface::class);
        $tablesOrm = array_map(static fn ($meta): string => $meta->getTableName(), $em->getMetadataFactory()->getAllMetadata());

        $tablesVues = $conteneur->get(Connection::class)->createSchemaManager()->listTableNames();

        $attendues = [...$tablesOrm, 'doctrine_migration_versions', 'messenger_messages'];
        sort($attendues);
        sort($tablesVues);
        self::assertSame($attendues, $tablesVues);
    }
}
