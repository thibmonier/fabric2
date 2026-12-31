<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\ActivitePersonneSemaine;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * shortcut: pas de table `fait_quotidien_personne` ; la requête lit `affectation`, `absence` et `collaborateur` à chaque appel
 * (une ligne par personne facturable et par semaine). À reprendre dans une table de faits si elle dépasse 200 ms (mesurée par ActiviteDbalTest).
 */
#[AsAlias(ActiviteLecture::class)]
final readonly class DbalActiviteLecture implements ActiviteLecture
{
    public function __construct(private Connection $connexion) {}

    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null): array
    {
        // Aucune colonne de motif n'existe dans `absence` : seuls des jours sortent d'ici.
        // Agrégats calculés une fois par table puis joints : des sous-requêtes corrélées gonflaient le coût estimé
        // au point de déclencher la compilation JIT de PostgreSQL, plus chère que la requête elle-même.
        $lignes = $this->connexion->fetchAllAssociative(
            "WITH semaines AS (
                 SELECT jour::date AS semaine FROM generate_series(CAST(:debut AS date), CAST(:fin AS date), INTERVAL '7 days') AS g(jour)
             ), affectations AS (
                 SELECT collaborateur_id, semaine,
                        SUM(jours) FILTER (WHERE nature = 'ferme') AS ferme,
                        SUM(jours) FILTER (WHERE nature = 'provisoire') AS provisoire
                 FROM affectation WHERE semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                 GROUP BY collaborateur_id, semaine
             ), absences AS (
                 SELECT collaborateur_id, semaine, SUM(jours) AS conges
                 FROM absence WHERE semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                 GROUP BY collaborateur_id, semaine
             )
             SELECT s.semaine::text AS semaine, c.capacite_hebdo_jours::text AS capacite,
                    COALESCE(a.ferme, 0)::text AS ferme, COALESCE(a.provisoire, 0)::text AS provisoire, COALESCE(b.conges, 0)::text AS conges
             FROM collaborateur c
             CROSS JOIN semaines s
             LEFT JOIN affectations a ON a.collaborateur_id = c.id AND a.semaine = s.semaine
             LEFT JOIN absences b ON b.collaborateur_id = c.id AND b.semaine = s.semaine
             WHERE c.facturable AND (CAST(:profil AS text) IS NULL OR c.profil_code = :profil)
             ORDER BY s.semaine, c.id",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d'), 'profil' => $profil],
        );

        return array_map(static fn(array $l): ActivitePersonneSemaine => new ActivitePersonneSemaine(
            new \DateTimeImmutable(self::texte($l['semaine'])),
            Quantite::depuis(self::texte($l['capacite'])),
            Quantite::depuis(self::texte($l['ferme'])),
            Quantite::depuis(self::texte($l['provisoire'])),
            Quantite::depuis(self::texte($l['conges'])),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
