<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\ObjetInterne;
use App\Integration\Domain\ReferentielInterne;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(ReferentielInterne::class)]
final readonly class DbalReferentielInterne implements ReferentielInterne
{
    public function __construct(private Connection $connexion) {}

    public function existe(TypeObjet $type, string $id): bool
    {
        if (!$type->estReference() || !Uuid::isValid($id)) {
            return false;
        }

        return false !== $this->connexion->fetchOne(\sprintf('SELECT 1 FROM %s WHERE id = :id', $this->table($type)), ['id' => $id]);
    }

    // shortcut: les 500 premiers objets par libellé suffisent au prototype ; passer à une recherche si le référentiel dépasse ce nombre.
    public function proposer(TypeObjet $type, int $limite): array
    {
        if (!$type->estReference()) {
            return [];
        }

        /** @var array<string, string> $libelles */
        $libelles = $this->connexion->fetchAllKeyValue(\sprintf(
            'SELECT id, %1$s AS libelle FROM %2$s ORDER BY libelle LIMIT %3$d',
            $this->libelle($type),
            $this->table($type),
            $limite,
        ));

        $objets = [];
        foreach ($libelles as $id => $libelle) {
            $objets[] = new ObjetInterne((string) $id, $libelle);
        }

        return $objets;
    }

    private function table(TypeObjet $type): string
    {
        return match ($type) {
            TypeObjet::Clients => 'client',
            TypeObjet::Collaborateurs => 'collaborateur',
            TypeObjet::Projets => 'projet',
            TypeObjet::Lots => 'lot',
            TypeObjet::Temps, TypeObjet::CoutsProfil, TypeObjet::Echeances, TypeObjet::Affectations, TypeObjet::Absences => throw new \LogicException('Ce type ne se relie pas.'),
        };
    }

    private function libelle(TypeObjet $type): string
    {
        return match ($type) {
            TypeObjet::Clients => 'nom',
            TypeObjet::Collaborateurs => "code || ' · ' || nom_affiche",
            TypeObjet::Projets => "code || ' · ' || nom",
            TypeObjet::Lots => 'libelle',
            TypeObjet::Temps, TypeObjet::CoutsProfil, TypeObjet::Echeances, TypeObjet::Affectations, TypeObjet::Absences => throw new \LogicException('Ce type ne se relie pas.'),
        };
    }
}
