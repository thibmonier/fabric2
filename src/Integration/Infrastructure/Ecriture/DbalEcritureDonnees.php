<?php

declare(strict_types=1);

// Story: US-002, US-005

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\EcritureEchouee;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AsAlias(EcritureDonnees::class)]
final readonly class DbalEcritureDonnees implements EcritureDonnees
{
    /** @param iterable<EcrivainObjets> $ecrivains */
    public function __construct(
        private Connection $connexion,
        #[AutowireIterator('app.integration.ecrivain')]
        private iterable $ecrivains,
    ) {}

    public function appliquer(Source $source, TypeObjet $type, array $lignes): array
    {
        if ([] === $lignes) {
            return [];
        }

        try {
            return $this->connexion->transactional(fn(): array => $this->ecrivain($type)->ecrire($source->id, $lignes));
        } catch (DbalException $erreur) {
            throw EcritureEchouee::depuis($erreur);
        }
    }

    private function ecrivain(TypeObjet $type): EcrivainObjets
    {
        foreach ($this->ecrivains as $ecrivain) {
            if ($ecrivain->type() === $type) {
                return $ecrivain;
            }
        }

        throw new \LogicException(\sprintf('Aucun écrivain pour le type « %s ».', $type->value));
    }
}
