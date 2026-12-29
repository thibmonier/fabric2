<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\Uid\Uuid;

/**
 * Upsert sur (source_id, cle_source), qui ne réécrit une ligne que si une valeur a changé (rejeu, US-005) ; les clés des objets référencés sont résolues en une requête par paquet (pas de N+1).
 * Une clé absente de la source est cherchée parmi les correspondances saisies (US-004) ; sans elle, la ligne est écartée
 * en anomalie « identifiant_inconnu ».
 */
abstract class EcrivainDbal implements EcrivainObjets
{
    public function __construct(protected readonly Connection $connexion) {}

    /** @return non-empty-string */
    abstract protected function table(): string;

    /** @return non-empty-list<string> colonnes propres, hors id, source_id et cle_source */
    abstract protected function colonnes(): array;

    /** @return array<string, TypeObjet> champ du fichier => type de l'objet référencé (clé de ligne = cle_source dans la même source) */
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
                $problemes[] = new ProblemeLigne($ligne->numero, TypeAnomalie::IdentifiantInconnu, $erreur->getMessage(), $erreur->reference);
            }
        }

        return $problemes;
    }

    /** @param array<string, array<string, string>> $ids */
    protected function reference(LigneImport $ligne, array $ids, string $champ): string
    {
        $cle = $ligne->valeur($champ);

        return $ids[$champ][$cle] ?? throw ReferenceIntrouvable::pour($champ, $this->references()[$champ], $cle);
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
        foreach ($this->references() as $champ => $type) {
            $cles = array_values(array_unique(array_filter(array_map(static fn(LigneImport $l): string => $l->valeur($champ), $lignes))));
            $ids[$champ] = [] === $cles ? [] : $this->idsParCle($type, $sourceId, $cles);
        }

        return $ids;
    }

    /**
     * @param list<string> $cles
     *
     * @return array<string, string> cle_source => id ; les correspondances ne servent que pour les clés absentes de la source
     */
    private function idsParCle(TypeObjet $type, string $sourceId, array $cles): array
    {
        $parametres = ['source' => $sourceId, 'cles' => $cles];
        $types = ['cles' => ArrayParameterType::STRING];
        /** @var array<string, string> $ids */
        $ids = $this->connexion->fetchAllKeyValue(
            \sprintf('SELECT cle_source, id FROM %s WHERE source_id = :source AND cle_source IN (:cles)', self::tableDe($type)),
            $parametres,
            $types,
        );
        /** @var array<string, string> $reliees */
        $reliees = $this->connexion->fetchAllKeyValue(
            'SELECT cle_source, id_interne FROM correspondance WHERE source_id = :source AND type_objet = :type AND cle_source IN (:cles)',
            $parametres + ['type' => $type->value],
            $types,
        );

        return $ids + $reliees;
    }

    /** @return non-empty-string */
    private static function tableDe(TypeObjet $type): string
    {
        return match ($type) {
            TypeObjet::Clients => 'client',
            TypeObjet::Collaborateurs => 'collaborateur',
            TypeObjet::Projets => 'projet',
            TypeObjet::Lots => 'lot',
            TypeObjet::Temps, TypeObjet::CoutsProfil, TypeObjet::Echeances, TypeObjet::Affectations, TypeObjet::Absences => throw new \LogicException('Aucun objet ne référence ce type.'),
        };
    }

    /** @param array<string, scalar|null> $valeurs */
    private function upsert(string $sourceId, LigneImport $ligne, array $valeurs): void
    {
        $colonnes = ['id', 'source_id', 'cle_source', ...array_keys($valeurs)];
        $parametres = ['id' => Uuid::v7()->toRfc4122(), 'source_id' => $sourceId, 'cle_source' => $ligne->cleSource()] + $valeurs;
        $types = array_map(static fn(mixed $v): ParameterType => \is_bool($v) ? ParameterType::BOOLEAN : ParameterType::STRING, $parametres);

        $this->connexion->executeStatement(\sprintf(
            'INSERT INTO %1$s AS cible (%2$s) VALUES (%3$s) ON CONFLICT (source_id, cle_source) DO UPDATE SET %4$s WHERE (%5$s) IS DISTINCT FROM (%6$s)',
            $this->table(),
            implode(', ', $colonnes),
            implode(', ', array_map(static fn(string $c): string => ':' . $c, $colonnes)),
            implode(', ', array_map(static fn(string $c): string => \sprintf('%1$s = EXCLUDED.%1$s', $c), array_keys($valeurs))),
            implode(', ', array_map(static fn(string $c): string => 'cible.' . $c, array_keys($valeurs))),
            implode(', ', array_map(static fn(string $c): string => 'EXCLUDED.' . $c, array_keys($valeurs))),
        ), $parametres, $types);
    }
}
