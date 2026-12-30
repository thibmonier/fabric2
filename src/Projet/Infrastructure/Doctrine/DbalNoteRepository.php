<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\TypeNote;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** DBAL et non ORM : la colonne `recherche` (tsvector généré) est lue par PostgreSQL seul. Le contenu n'est jamais journalisé. */
#[AsAlias(NoteRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'note'])]
final readonly class DbalNoteRepository implements NoteRepository
{
    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(Note $note): void
    {
        $this->connexion->insert('note', [
            'id' => $note->id,
            'projet_id' => $note->projetId,
            'type' => $note->type->value,
            'contenu' => $note->contenu,
            'auteur' => $note->auteur,
            'cree_le' => $note->creeLe->format('Y-m-d\TH:i:sP'),
            'responsable' => $note->responsable,
            'echeance' => $note->echeance?->format('Y-m-d'),
        ]);
    }

    public function fil(string $projetId, ?string $recherche, ?TypeNote $type): array
    {
        $sql = 'SELECT id, projet_id, type, contenu, auteur, cree_le, responsable, echeance FROM note WHERE projet_id = :projet';
        $parametres = ['projet' => $projetId];
        if (null !== $recherche) {
            $sql .= " AND recherche @@ plainto_tsquery('french', :recherche)";
            $parametres['recherche'] = $recherche;
        }
        if (null !== $type) {
            $sql .= ' AND type = :type';
            $parametres['type'] = $type->value;
        }

        return array_map($this->note(...), $this->connexion->fetchAllAssociative($sql . ' ORDER BY cree_le DESC, id DESC', $parametres));
    }

    public function decompte(string $projetId): array
    {
        $decompte = array_fill_keys(array_column(TypeNote::cases(), 'value'), 0);
        /** @var array<string, int|string> $lignes */
        $lignes = $this->connexion->fetchAllKeyValue('SELECT type, count(*) FROM note WHERE projet_id = :projet GROUP BY type', ['projet' => $projetId]);
        foreach ($lignes as $type => $nombre) {
            $decompte[$type] = (int) $nombre;
        }

        return $decompte;
    }

    public function actionsEchues(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            "SELECT id, projet_id, type, contenu, auteur, cree_le, responsable, echeance FROM note
             WHERE type = 'action' AND projet_id IN (:projets) AND echeance >= :depuis AND echeance < :avant ORDER BY echeance, cree_le, id",
            ['projets' => $projetIds, 'depuis' => $depuis->format('Y-m-d'), 'avant' => $avant->format('Y-m-d')],
            ['projets' => ArrayParameterType::STRING],
        );

        return array_map($this->note(...), $lignes);
    }

    /** @param array<string, mixed> $ligne */
    private function note(array $ligne): Note
    {
        return new Note(
            self::texte($ligne['id']),
            self::texte($ligne['projet_id']),
            TypeNote::from(self::texte($ligne['type'])),
            self::texte($ligne['contenu']),
            self::texte($ligne['auteur']),
            new \DateTimeImmutable(self::texte($ligne['cree_le'])),
            \is_string($ligne['responsable']) ? $ligne['responsable'] : null,
            \is_string($ligne['echeance']) ? new \DateTimeImmutable($ligne['echeance'], new \DateTimeZone('Europe/Paris')) : null,
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
