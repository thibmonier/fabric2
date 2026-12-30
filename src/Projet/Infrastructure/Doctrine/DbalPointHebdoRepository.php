<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013, US-018

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Projet\Domain\SuiviJalon;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** Lecture et écriture en DBAL : l'unicité (projet, semaine) est tenue par la base, y compris sous deux requêtes simultanées. */
#[AsAlias(PointHebdoRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'point_hebdo'])]
#[AutoconfigureTag('app.table_dbal', ['table' => 'cotation'])]
final readonly class DbalPointHebdoRepository implements PointHebdoRepository
{
    private const string LECTURE = 'SELECT p.id, p.projet_id, p.semaine, p.synthese, p.statut_global, p.statut_affiche, p.justification, p.consomme_jours, p.reste_a_faire_jours, p.atterrissage_jours, p.saisi_par, p.saisi_le, p.jalon_id, p.jalon_date, p.confiance_jalon, p.derive_jalon_jours, j.libelle AS jalon_libelle FROM point_hebdo p LEFT JOIN jalon j ON j.id = p.jalon_id';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(PointHebdo $point): void
    {
        try {
            $this->connexion->transactional(function () use ($point): void {
                $this->inserer($point);
            });
        } catch (UniqueConstraintViolationException $erreur) {
            $existant = $this->deLaSemaine($point->projetId, $point->semaine);
            throw null === $existant ? $erreur : new PointHebdoDejaEnregistre($existant, $erreur);
        }
    }

    private function inserer(PointHebdo $point): void
    {
        $this->connexion->insert('point_hebdo', [
            'id' => $point->id,
            'projet_id' => $point->projetId,
            'semaine' => $point->semaine->format('Y-m-d'),
            'synthese' => $point->synthese,
            'statut_global' => $point->statutGlobal->saisi->value,
            'statut_affiche' => $point->statutGlobal->affiche->value,
            'justification' => $point->statutGlobal->justification,
            'consomme_jours' => $point->consommeJours,
            'reste_a_faire_jours' => $point->resteAFaireJours,
            'atterrissage_jours' => $point->atterrissageJours,
            'saisi_par' => $point->saisiPar,
            'saisi_le' => $point->saisiLe->format('Y-m-d\TH:i:sP'),
            'jalon_id' => $point->jalon?->jalonId,
            'jalon_date' => $point->jalon?->date->format('Y-m-d'),
            'confiance_jalon' => $point->jalon?->confiance,
            'derive_jalon_jours' => $point->jalon?->deriveJours,
        ]);
        foreach ($point->cotations->toutes() as $cotation) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $point->id, 'axe' => $cotation->axe->value, 'niveau' => $cotation->niveau->value, 'tendance' => $cotation->tendance->value]);
        }
    }

    public function deLaSemaine(string $projetId, \DateTimeImmutable $semaine): ?PointHebdo
    {
        return $this->un(self::LECTURE . ' WHERE p.projet_id = :projet AND p.semaine = :semaine', ['projet' => $projetId, 'semaine' => $semaine->format('Y-m-d')]);
    }

    public function projetsAvecPoint(array $projetIds, \DateTimeImmutable $semaine): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $ids = $this->connexion->fetchFirstColumn(
            'SELECT projet_id FROM point_hebdo WHERE semaine = :semaine AND projet_id IN (:ids)',
            ['semaine' => $semaine->format('Y-m-d'), 'ids' => $projetIds],
            ['ids' => \Doctrine\DBAL\ArrayParameterType::STRING],
        );

        return array_values(array_filter($ids, \is_string(...)));
    }

    public function deLaSemaineDesProjets(array $projetIds, \DateTimeImmutable $semaine): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            self::LECTURE . ' WHERE p.semaine = :semaine AND p.projet_id IN (:ids)',
            ['semaine' => $semaine->format('Y-m-d'), 'ids' => $projetIds],
            ['ids' => ArrayParameterType::STRING],
        );

        return array_column(array_map(static fn(PointHebdo $p): array => [$p->projetId, $p], $this->hydrater($lignes)), 1, 0);
    }

    public function precedent(string $projetId, \DateTimeImmutable $avant): ?PointHebdo
    {
        return $this->un(self::LECTURE . ' WHERE p.projet_id = :projet AND p.semaine < :avant ORDER BY p.semaine DESC LIMIT 1', ['projet' => $projetId, 'avant' => $avant->format('Y-m-d')]);
    }

    public function historique(string $projetId): array
    {
        return $this->hydrater($this->connexion->fetchAllAssociative(self::LECTURE . ' WHERE p.projet_id = :projet ORDER BY p.semaine DESC', ['projet' => $projetId]));
    }

    /** @param array<string, string> $parametres */
    private function un(string $sql, array $parametres): ?PointHebdo
    {
        $ligne = $this->connexion->fetchAssociative($sql, $parametres);

        return false === $ligne ? null : $this->hydrater([$ligne])[0];
    }

    /**
     * Les cotations de tous les points lus viennent d'une seule requête.
     *
     * @param list<array<string, mixed>> $lignes
     *
     * @return list<PointHebdo>
     */
    private function hydrater(array $lignes): array
    {
        $ids = array_map(static fn(array $ligne): string => self::texte($ligne['id']), $lignes);
        $cotations = [] === $ids ? [] : $this->connexion->fetchAllAssociative('SELECT point_hebdo_id, axe, niveau, tendance FROM cotation WHERE point_hebdo_id IN (:ids)', ['ids' => $ids], ['ids' => ArrayParameterType::STRING]);
        $parPoint = [];
        foreach ($cotations as $c) {
            $parPoint[self::texte($c['point_hebdo_id'])][] = Cotation::depuis(self::texte($c['axe']), self::texte($c['niveau']), self::texte($c['tendance']));
        }

        return array_map(fn(array $ligne): PointHebdo => $this->point($ligne, $parPoint[self::texte($ligne['id'])] ?? []), $lignes);
    }

    /**
     * @param array<string, mixed> $ligne
     * @param list<Cotation>       $cotations
     */
    private function point(array $ligne, array $cotations): PointHebdo
    {
        return new PointHebdo(
            self::texte($ligne['id']),
            self::texte($ligne['projet_id']),
            new \DateTimeImmutable(self::texte($ligne['semaine'])),
            self::texteOuNull($ligne['synthese']),
            StatutGlobal::releve(Statut::depuis(self::texte($ligne['statut_global']), 'statutGlobal'), Statut::depuis(self::texte($ligne['statut_affiche']), 'statutGlobal'), self::texteOuNull($ligne['justification'])),
            Cotations::depuis($cotations),
            self::suivi($ligne),
            self::texteOuNull($ligne['consomme_jours']),
            self::texteOuNull($ligne['reste_a_faire_jours']),
            self::texteOuNull($ligne['atterrissage_jours']),
            self::texte($ligne['saisi_par']),
            new \DateTimeImmutable(self::texte($ligne['saisi_le'])),
        );
    }

    /** @param array<string, mixed> $ligne */
    private static function suivi(array $ligne): ?SuiviJalon
    {
        if (null === $ligne['jalon_id']) {
            return null;
        }
        $confiance = $ligne['confiance_jalon'];
        $derive = $ligne['derive_jalon_jours'];
        if (!\is_int($confiance) || !\is_int($derive)) {
            throw new \UnexpectedValueException('Confiance et dérive du jalon attendues.');
        }

        return new SuiviJalon(self::texte($ligne['jalon_id']), self::texte($ligne['jalon_libelle']), new \DateTimeImmutable(self::texte($ligne['jalon_date'])), $confiance, $derive);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }

    private static function texteOuNull(mixed $valeur): ?string
    {
        return null === $valeur ? null : self::texte($valeur);
    }
}
