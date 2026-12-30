<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\CoutsConsommes;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/**
 * Coût = Σ jours × tarif du profil en vigueur le jour travaillé (dernier `valable_du` ≤ jour). Le coût vient du profil, jamais d'une personne :
 * aucune lecture ne renvoie un tarif individuel, seulement le total et le nombre de personnes distinctes.
 */
#[AsAlias(CoutsConsommes::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'cout_profil'])]
final readonly class DbalCoutsConsommes implements CoutsConsommes
{
    private const string REQUETE = <<<'SQL'
        SELECT COUNT(DISTINCT t.collaborateur_id) AS personnes,
               COUNT(*) FILTER (WHERE tarif.cout_journalier IS NULL) AS sans_tarif,
               ROUND(COALESCE(SUM(t.jours * tarif.cout_journalier), 0), 2)::text AS euros
        FROM temps t
        JOIN collaborateur c ON c.id = t.collaborateur_id
        LEFT JOIN LATERAL (
            SELECT cp.cout_journalier FROM cout_profil cp
            WHERE cp.profil_code = c.profil_code AND cp.valable_du <= t.jour
            ORDER BY cp.valable_du DESC LIMIT 1
        ) tarif ON TRUE
        WHERE t.projet_id = :projet AND t.jour <= :jour
        SQL;

    public function __construct(private Connection $connexion) {}

    public function coutConsomme(string $projetId, \DateTimeImmutable $jour): CoutConsomme
    {
        if (!Uuid::isValid($projetId)) {
            return new CoutConsomme(Quantite::zero(), 0);
        }
        $ligne = $this->connexion->fetchAssociative(self::REQUETE, ['projet' => $projetId, 'jour' => $jour->format('Y-m-d')]);
        if (false === $ligne) {
            return new CoutConsomme(Quantite::zero(), 0);
        }

        return new CoutConsomme(0 === self::entier($ligne['sans_tarif']) ? Quantite::depuis(self::texte($ligne['euros'])) : null, self::entier($ligne['personnes']));
    }

    private static function entier(mixed $valeur): int
    {
        return \is_int($valeur) ? $valeur : throw new \UnexpectedValueException('Entier attendu.');
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
