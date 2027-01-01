<?php

declare(strict_types=1);

// Story: US-047

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\BesoinsLecture;
use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\LigneCouverture;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** Les besoins déclarés rapprochés des affectations du même projet et du même profil (celui de la personne affectée), semaine par semaine. */
#[AsAlias(BesoinsLecture::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'besoin'])]
final readonly class DbalBesoinsLecture implements BesoinsLecture
{
    public function __construct(private Connection $connexion) {}

    public function couvertures(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null, ?string $projetId = null, ?FiltreAffectations $affectations = null): array
    {
        if (null !== $projetId && !Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            "WITH semaines AS (
                 SELECT jour::date AS semaine FROM generate_series(CAST(:debut AS date), CAST(:fin AS date), INTERVAL '7 days') AS g(jour)
             ), affectations AS (
                 SELECT a.projet_id, c.profil_code, a.semaine,
                        SUM(a.jours) FILTER (WHERE a.nature = 'ferme') AS ferme,
                        SUM(a.jours) FILTER (WHERE a.nature = 'provisoire') AS provisoire
                 FROM affectation a JOIN collaborateur c ON c.id = a.collaborateur_id
                 WHERE a.semaine BETWEEN CAST(:debut AS date) AND CAST(:fin AS date)
                 GROUP BY a.projet_id, c.profil_code, a.semaine
             )
             SELECT b.id, b.projet_id, p.nom AS projet_nom, b.profil_code, s.semaine::text AS semaine, b.jours_par_semaine::text AS besoin,
                    COALESCE(a.ferme, 0)::text AS ferme, COALESCE(a.provisoire, 0)::text AS provisoire
             FROM besoin b
             JOIN projet p ON p.id = b.projet_id
             JOIN semaines s ON s.semaine BETWEEN date_trunc('week', b.du)::date AND date_trunc('week', b.au)::date
             LEFT JOIN affectations a ON a.projet_id = b.projet_id AND a.profil_code = b.profil_code AND a.semaine = s.semaine
             WHERE (CAST(:profil AS text) IS NULL OR b.profil_code = :profil) AND (CAST(:projet AS uuid) IS NULL OR b.projet_id = CAST(:projet AS uuid))
               AND (CAST(:client AS uuid) IS NULL OR p.client_id = CAST(:client AS uuid)) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar))
             ORDER BY s.semaine, b.profil_code, b.id",
            ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d'), 'profil' => $profil, 'projet' => $projetId, 'client' => $affectations?->client, 'type' => $affectations?->type],
        );

        return array_map(static fn(array $l): LigneCouverture => new LigneCouverture(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['profil_code']),
            new \DateTimeImmutable(self::texte($l['semaine'])),
            Quantite::depuis(self::texte($l['besoin'])),
            Quantite::depuis(self::texte($l['ferme'])),
            Quantite::depuis(self::texte($l['provisoire'])),
            self::texte($l['projet_nom']),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
