<?php

declare(strict_types=1);

// Story: US-006, US-022

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Statistiques\Domain\SourceFaits;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

/** Lit les tables des modules Projet et Staffing en SQL : le Domain de Statistiques ne les connaît pas. */
#[AsAlias(SourceFaits::class)]
final readonly class DbalSourceFaits implements SourceFaits
{
    // Le dernier reste à faire de chaque (lot, profil) avant la fin du jour, additionné par lot ; un lot sans saisie donne NULL.
    // ADR-014 : dès qu'un lot a une saisie par profil, ses saisies sans profil ne comptent plus (elles y seraient comptées deux fois).
    private const string RESTE_A_FAIRE = <<<'SQL'
        SELECT r.total
        FROM lot l
        LEFT JOIN (
            SELECT lot_id, SUM(jours) AS total
            FROM (
                SELECT DISTINCT ON (lot_id, COALESCE(profil_code, '')) lot_id, jours
                FROM (
                    SELECT lot_id, profil_code, jours, saisi_le, id, bool_or(profil_code IS NOT NULL) OVER (PARTITION BY lot_id) AS ventile
                    FROM reste_a_faire
                    WHERE saisi_le < :fin
                ) saisies
                WHERE profil_code IS NOT NULL OR NOT ventile
                ORDER BY lot_id, COALESCE(profil_code, ''), saisi_le DESC, id DESC
            ) derniers
            GROUP BY lot_id
        ) r ON r.lot_id = l.id
        WHERE l.projet_id = :projet
        SQL;

    public function __construct(private Connection $connexion) {}

    public function sommes(string $projetId, \DateTimeImmutable $jour): ?SommesFaits
    {
        if (!Uuid::isValid($projetId) || false === $this->connexion->fetchOne('SELECT 1 FROM projet WHERE id = :projet', ['projet' => $projetId])) {
            return null;
        }

        return new SommesFaits($this->consomme($projetId, $jour), $this->resteAFaire($projetId, $jour));
    }

    public function premierJourDeTemps(string $projetId): ?\DateTimeImmutable
    {
        if (!Uuid::isValid($projetId)) {
            return null;
        }
        $jour = $this->connexion->fetchOne('SELECT MIN(jour) FROM temps WHERE projet_id = :projet', ['projet' => $projetId]);

        return \is_string($jour) ? new \DateTimeImmutable($jour) : null;
    }

    private function consomme(string $projetId, \DateTimeImmutable $jour): Quantite
    {
        $somme = $this->connexion->fetchOne(
            'SELECT COALESCE(SUM(jours), 0) FROM temps WHERE projet_id = :projet AND jour <= :jour',
            ['projet' => $projetId, 'jour' => $jour->format('Y-m-d')],
        );

        return Quantite::depuis(self::texte($somme));
    }

    private function resteAFaire(string $projetId, \DateTimeImmutable $jour): ?Quantite
    {
        $fin = new \DateTimeImmutable($jour->format('Y-m-d') . ' 00:00:00', new \DateTimeZone('Europe/Paris'));
        $totaux = $this->connexion->fetchFirstColumn(self::RESTE_A_FAIRE, ['projet' => $projetId, 'fin' => $fin->modify('+1 day')->format('c')]);
        if ([] === $totaux) {
            return null;
        }

        $reste = Quantite::zero();
        foreach ($totaux as $total) {
            if (null === $total) {
                return null;
            }
            $reste = $reste->plus(Quantite::depuis(self::texte($total)));
        }

        return $reste;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
