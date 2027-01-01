<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\OccupationPersonneSemaine;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RessourcesLecture;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * shortcut: pas de table de faits hebdomadaires ; la requête lit `affectation`, `absence` et `collaborateur` à chaque appel (une ligne par personne
 * facturable et par semaine, index sur `semaine`). À reprendre dans une table de faits si elle dépasse 200 ms sur 52 semaines (mesurée par RessourcesDbalTest).
 */
#[AsAlias(RessourcesLecture::class)]
final readonly class DbalRessourcesLecture implements RessourcesLecture
{
    public function __construct(private Connection $connexion) {}

    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null, ?FiltreAffectations $affectations = null): array
    {
        // Aucune colonne de motif n'existe dans `absence` : seuls des jours sortent d'ici. Agrégats calculés une fois par table puis joints
        // (même forme que DbalActiviteLecture : des sous-requêtes corrélées déclenchaient la compilation JIT de PostgreSQL).
        $lignes = $this->connexion->fetchAllAssociative(
            "WITH semaines AS (
                 SELECT jour::date AS semaine FROM generate_series(CAST(:debut AS date), CAST(:fin AS date), INTERVAL '7 days') AS g(jour)
             ), affectations AS (
                 SELECT a.collaborateur_id, a.semaine,
                        SUM(a.jours) FILTER (WHERE a.nature = 'ferme') AS ferme,
                        SUM(a.jours) FILTER (WHERE a.nature = 'provisoire') AS provisoire
                 FROM affectation a JOIN projet p ON p.id = a.projet_id
                 WHERE a.semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                   AND (CAST(:client AS uuid) IS NULL OR p.client_id = CAST(:client AS uuid)) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar))
                 GROUP BY a.collaborateur_id, a.semaine
             ), absences AS (
                 SELECT collaborateur_id, semaine, SUM(jours) AS conges
                 FROM absence WHERE semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                 GROUP BY collaborateur_id, semaine
             )
             SELECT c.id AS personne, c.nom_affiche AS nom, c.profil_code AS profil, s.semaine::text AS semaine, c.capacite_hebdo_jours::text AS capacite,
                    COALESCE(a.ferme, 0)::text AS ferme, COALESCE(a.provisoire, 0)::text AS provisoire, COALESCE(b.conges, 0)::text AS conges
             FROM collaborateur c
             CROSS JOIN semaines s
             LEFT JOIN affectations a ON a.collaborateur_id = c.id AND a.semaine = s.semaine
             LEFT JOIN absences b ON b.collaborateur_id = c.id AND b.semaine = s.semaine
             WHERE c.facturable AND (CAST(:profil AS text) IS NULL OR c.profil_code = :profil)
               AND (NOT CAST(:filtre AS boolean) OR c.id IN (SELECT collaborateur_id FROM affectations))
             ORDER BY s.semaine, c.nom_affiche, c.id",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d'), 'profil' => $profil, 'client' => $affectations?->client, 'type' => $affectations?->type, 'filtre' => $affectations?->estActif() ?? false],
            ['filtre' => ParameterType::BOOLEAN],
        );

        return array_map(static fn(array $l): OccupationPersonneSemaine => new OccupationPersonneSemaine(
            self::texte($l['personne']),
            self::texte($l['nom']),
            \is_string($l['profil']) ? $l['profil'] : null,
            new \DateTimeImmutable(self::texte($l['semaine'])),
            Quantite::depuis(self::texte($l['capacite'])),
            Quantite::depuis(self::texte($l['ferme'])),
            Quantite::depuis(self::texte($l['provisoire'])),
            Quantite::depuis(self::texte($l['conges'])),
        ), $lignes);
    }

    public function affectationsConnues(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?FiltreAffectations $affectations = null): bool
    {
        return (bool) $this->connexion->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM affectation a JOIN projet p ON p.id = a.projet_id WHERE a.semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                 AND (CAST(:client AS uuid) IS NULL OR p.client_id = CAST(:client AS uuid)) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar)))',
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d'), 'client' => $affectations?->client, 'type' => $affectations?->type],
        );
    }

    public function clients(): array
    {
        /** @var list<array{id: string, nom: string}> $lignes */
        $lignes = $this->connexion->fetchAllAssociative('SELECT id::text AS id, nom FROM client ORDER BY nom, id');

        return array_map(static fn(array $l): ClientFinance => new ClientFinance($l['id'], $l['nom']), $lignes);
    }

    public function profils(): array
    {
        /** @var list<string> $profils */
        $profils = $this->connexion->fetchFirstColumn("SELECT DISTINCT profil_code FROM collaborateur WHERE facturable AND profil_code IS NOT NULL AND profil_code <> '' ORDER BY profil_code");

        return $profils;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
