<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\Anomalie;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(ImportRepository::class)]
final readonly class DoctrineImportRepository implements ImportRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function prochaineIdentite(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function enregistrer(Import $import): void
    {
        $this->entityManager->persist($import);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $erreur) {
            // Deux dépôts simultanés pour une source (index « un seul import en cours ») ou le même lot déposé deux fois en même temps.
            throw ImportEnCours::pourSource($import->source->code);
        }
    }

    public function parId(string $id): ?Import
    {
        return Uuid::isValid($id) ? $this->entityManager->find(Import::class, $id) : null;
    }

    public function parEmpreinte(Source $source, string $empreinte): ?Import
    {
        return $this->entityManager->getRepository(Import::class)->findOneBy(['source' => $source, 'empreinte' => $empreinte]);
    }

    public function enCoursPour(Source $source, ?TypeObjet $type = null): bool
    {
        return false !== $this->entityManager->getConnection()->fetchOne(
            'SELECT 1 FROM import WHERE source_id = :source AND statut IN (:statuts) AND (CAST(:type AS varchar) IS NULL OR type_objet = :type)',
            ['source' => $source->id, 'statuts' => [StatutImport::Recu->value, StatutImport::Valide->value], 'type' => $type?->value],
            ['statuts' => ArrayParameterType::STRING],
        );
    }

    public function derniers(int $nombre): array
    {
        return $this->entityManager->getRepository(Import::class)->findBy([], ['recuLe' => 'DESC'], $nombre);
    }

    public function avecFichierRecuAvant(\DateTimeImmutable $limite): array
    {
        /** @var list<Import> $imports */
        $imports = $this->entityManager->getRepository(Import::class)->createQueryBuilder('i')
            ->where('i.emplacement IS NOT NULL AND i.recuLe < :limite AND i.statut IN (:termines)')
            ->setParameter('limite', $limite)
            ->setParameter('termines', array_map(static fn(StatutImport $s): string => $s->value, array_filter(StatutImport::cases(), static fn(StatutImport $s): bool => $s->estTermine())))
            ->getQuery()->getResult();

        return $imports;
    }

    public function dernierDeLaSource(string $code, bool $appliqueSeulement = false): ?Import
    {
        $requete = $this->entityManager->createQueryBuilder()
            ->select('i')->from(Import::class, 'i')->join('i.source', 's')
            ->where('s.code = :code')->setParameter('code', $code)
            ->orderBy('i.recuLe', 'DESC')->setMaxResults(1);
        if ($appliqueSeulement) {
            $requete->andWhere('i.statut = :statut')->setParameter('statut', StatutImport::Applique);
        }

        $import = $requete->getQuery()->getOneOrNullResult();

        return $import instanceof Import ? $import : null;
    }

    // Insertion directe : des milliers d'anomalies ne doivent pas encombrer l'unité de travail de l'ORM.
    public function ajouterAnomalies(Import $import, array $problemes): void
    {
        $connexion = $this->entityManager->getConnection();
        $connexion->transactional(function () use ($connexion, $import, $problemes): void {
            foreach ($problemes as $probleme) {
                $connexion->insert('anomalie', [
                    'id' => Uuid::v7()->toRfc4122(),
                    'import_id' => $import->id,
                    'ligne' => $probleme->ligne,
                    'type' => $probleme->type->value,
                    'message' => mb_substr($probleme->message, 0, 500),
                    'resolue' => 0,
                    'type_objet_reference' => $probleme->reference?->type->value,
                    'cle_reference' => null === $probleme->reference ? null : mb_substr($probleme->reference->cle, 0, 100),
                ], ['resolue' => ParameterType::BOOLEAN]);
            }
        });
    }

    public function anomaliesDe(Import $import, int $limite): array
    {
        return $this->entityManager->getRepository(Anomalie::class)->findBy(['import' => $import], ['ligne' => 'ASC'], $limite);
    }

    public function marquerAnomaliesResolues(Import $import): void
    {
        $this->entityManager->getConnection()->executeStatement('UPDATE anomalie SET resolue = TRUE WHERE import_id = :import', ['import' => $import->id]);
    }

    public function fusionnerAnomaliesRepetees(Import $import): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'DELETE FROM anomalie ancienne USING anomalie ouverte
             WHERE ancienne.import_id = :import AND ancienne.resolue
               AND ouverte.import_id = ancienne.import_id AND NOT ouverte.resolue
               AND ouverte.ligne = ancienne.ligne AND ouverte.type = ancienne.type',
            ['import' => $import->id],
        );
    }

    public function nombresAnomalies(array $imports): array
    {
        $nombres = array_fill_keys(array_map(static fn(Import $import): string => $import->id, $imports), 0);
        if ([] === $nombres) {
            return [];
        }

        $lignes = $this->entityManager->getConnection()->fetchAllKeyValue(
            'SELECT import_id, COUNT(*) FROM anomalie WHERE import_id IN (:ids) AND NOT resolue GROUP BY import_id',
            ['ids' => array_keys($nombres)],
            ['ids' => ArrayParameterType::STRING],
        );
        foreach ($lignes as $id => $nombre) {
            $nombres[(string) $id] = \is_numeric($nombre) ? (int) $nombre : 0;
        }

        return $nombres;
    }
}
