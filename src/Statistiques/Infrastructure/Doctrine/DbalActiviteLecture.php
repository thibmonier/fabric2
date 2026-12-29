<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\ActivitePersonneSemaine;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * shortcut: pas de table `fait_quotidien_personne` ; la requête lit `affectation`, `absence` et `collaborateur` à chaque appel
 * (une ligne par personne facturable et par semaine). À reprendre dans une table de faits si elle dépasse 200 ms (mesurée par ActiviteDbalTest).
 */
#[AsAlias(ActiviteLecture::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'affectation'])]
#[AutoconfigureTag('app.table_dbal', ['table' => 'absence'])]
#[AutoconfigureTag('app.table_dbal', ['table' => 'collaborateur'])]
final readonly class DbalActiviteLecture implements ActiviteLecture
{
    public function __construct(private Connection $connexion) {}

    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        // Aucune colonne de motif n'existe dans `absence` : seuls des jours sortent d'ici.
        $lignes = $this->connexion->fetchAllAssociative(
            "SELECT s.semaine::date::text AS semaine, c.capacite_hebdo_jours::text AS capacite,
                    COALESCE((SELECT SUM(a.jours) FROM affectation a WHERE a.collaborateur_id = c.id AND a.semaine = s.semaine AND a.nature = 'ferme'), 0)::text AS ferme,
                    COALESCE((SELECT SUM(a.jours) FROM affectation a WHERE a.collaborateur_id = c.id AND a.semaine = s.semaine AND a.nature = 'provisoire'), 0)::text AS provisoire,
                    COALESCE((SELECT SUM(b.jours) FROM absence b WHERE b.collaborateur_id = c.id AND b.semaine = s.semaine), 0)::text AS conges
             FROM collaborateur c
             CROSS JOIN generate_series(CAST(:debut AS date), CAST(:fin AS date), INTERVAL '7 days') AS s(semaine)
             WHERE c.facturable
             ORDER BY s.semaine, c.id",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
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
