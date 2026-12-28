<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\TypeAnomalie;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\Uid\Uuid;

/**
 * Upsert sur (source_id, cle_source) ; les clés des objets référencés sont résolues en une requête par paquet (pas de N+1).
 * Une référence introuvable écarte la ligne (anomalie) ; la correspondance d'identifiants entre sources vient avec US-004.
 */
abstract class EcrivainDbal implements EcrivainObjets
{
    public function __construct(protected readonly Connection $connexion) {}

    /** @return non-empty-string */
    abstract protected function table(): string;

    /** @return non-empty-list<string> colonnes propres, hors id, source_id et cle_source */
    abstract protected function colonnes(): array;

    /** @return array<string, string> champ du fichier => table référencée (clé de ligne = cle_source de la même source) */
    protected function references(): array
    {
        return [];
    }

    /**
     * @param array<string, array<string, string>> $ids champ => (cle_source => id)
     *
     * @return array<string, scalar|null> colonne => valeur
     *
     * @throws ReferenceIntrouvable
     */
    abstract protected function valeurs(LigneImport $ligne, array $ids): array;

    final public function ecrire(string $sourceId, array $lignes): array
    {
        $ids = $this->resoudre($sourceId, $lignes);
        $problemes = [];
        foreach ($lignes as $ligne) {
            try {
                $this->upsert($sourceId, $ligne, $this->valeurs($ligne, $ids));
            } catch (ReferenceIntrouvable $erreur) {
                $problemes[] = new ProblemeLigne($ligne->numero, TypeAnomalie::Valeur, $erreur->getMessage());
            }
        }

        return $problemes;
    }

    /** @param array<string, array<string, string>> $ids */
    protected function reference(LigneImport $ligne, array $ids, string $champ): string
    {
        $cle = $ligne->valeur($champ);

        return $ids[$champ][$cle] ?? throw ReferenceIntrouvable::pour($champ, $cle);
    }

    /** @param array<string, array<string, string>> $ids */
    protected function referenceFacultative(LigneImport $ligne, array $ids, string $champ): ?string
    {
        return '' === $ligne->valeur($champ) ? null : $this->reference($ligne, $ids, $champ);
    }

    /**
     * @param list<LigneImport> $lignes
     *
     * @return array<string, array<string, string>>
     */
    private function resoudre(string $sourceId, array $lignes): array
    {
        $ids = [];
        foreach ($this->references() as $champ => $table) {
            $cles = array_values(array_unique(array_filter(array_map(static fn(LigneImport $l): string => $l->valeur($champ), $lignes))));
            $ids[$champ] = [] === $cles ? [] : $this->idsParCle($table, $sourceId, $cles);
        }

        return $ids;
    }

    /**
     * @param list<string> $cles
     *
     * @return array<string, string>
     */
    private function idsParCle(string $table, string $sourceId, array $cles): array
    {
        /** @var array<string, string> $ids */
        $ids = $this->connexion->fetchAllKeyValue(
            \sprintf('SELECT cle_source, id FROM %s WHERE source_id = :source AND cle_source IN (:cles)', $table),
            ['source' => $sourceId, 'cles' => $cles],
            ['cles' => ArrayParameterType::STRING],
        );

        return $ids;
    }

    /** @param array<string, scalar|null> $valeurs */
    private function upsert(string $sourceId, LigneImport $ligne, array $valeurs): void
    {
        $colonnes = ['id', 'source_id', 'cle_source', ...array_keys($valeurs)];
        $parametres = ['id' => Uuid::v7()->toRfc4122(), 'source_id' => $sourceId, 'cle_source' => $ligne->cleSource()] + $valeurs;
        $types = array_map(static fn(mixed $v): ParameterType => \is_bool($v) ? ParameterType::BOOLEAN : ParameterType::STRING, $parametres);

        $this->connexion->executeStatement(\sprintf(
            'INSERT INTO %s (%s) VALUES (%s) ON CONFLICT (source_id, cle_source) DO UPDATE SET %s',
            $this->table(),
            implode(', ', $colonnes),
            implode(', ', array_map(static fn(string $c): string => ':' . $c, $colonnes)),
            implode(', ', array_map(static fn(string $c): string => \sprintf('%1$s = EXCLUDED.%1$s', $c), array_keys($valeurs))),
        ), $parametres, $types);
    }
}
