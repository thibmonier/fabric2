<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use Doctrine\DBAL\Schema\AbstractAsset;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * Écarte du schéma ORM les tables lues et écrites en DBAL (doctrine:migrations:diff ne doit pas les proposer à la suppression).
 * Chaque dépôt déclare ses tables par #[AutoconfigureTag('app.table_dbal', ['table' => 'nom'])] : aucune liste commune à éditer.
 */
#[AutoconfigureTag('doctrine.dbal.schema_filter')]
final class FiltreSchemaDbal
{
    /** Table gérée par PdoSessionHandler, qui n'a pas de dépôt. */
    private const string TABLE_SESSIONS = 'sessions';

    /** @var list<string>|null */
    private ?array $tables = null;

    /** @param ServiceProviderInterface<object> $depots */
    public function __construct(
        #[AutowireLocator('app.table_dbal', indexAttribute: 'table')]
        private readonly ServiceProviderInterface $depots,
    ) {}

    /** @param string|AbstractAsset<*> $actif */
    public function __invoke(string|AbstractAsset $actif): bool
    {
        $nom = $actif instanceof AbstractAsset ? $actif->getName() : $actif;
        $this->tables ??= [self::TABLE_SESSIONS, ...array_keys($this->depots->getProvidedServices())];

        return !\in_array($nom, $this->tables, true);
    }
}
