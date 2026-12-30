<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\JournalAppelsIa;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** Table appel_ia : profil, heure, taille de l'entrée, durée et résultat ; jamais la consigne ni la réponse. */
#[AsAlias(JournalAppelsIa::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'appel_ia'])]
final readonly class DbalJournalAppelsIa implements JournalAppelsIa
{
    public function __construct(private Connection $connexion) {}

    public function appelsDepuis(string $profil, \DateTimeImmutable $debut): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia WHERE profil = :profil AND appele_le >= :debut', ['profil' => $profil, 'debut' => $debut->format('c')]);

        return is_numeric($nombre) ? (int) $nombre : 0;
    }

    /** Le verrou de transaction sérialise les demandes d'un même profil entre le comptage et l'insertion (il se libère au COMMIT). */
    public function reserver(string $profil, \DateTimeImmutable $appeleLe, \DateTimeImmutable $debutDeJournee, int $plafond, int $tailleEntree): ?string
    {
        return $this->connexion->transactional(function () use ($profil, $appeleLe, $debutDeJournee, $plafond, $tailleEntree): ?string {
            $this->connexion->executeStatement('SELECT pg_advisory_xact_lock(hashtext(:cle))', ['cle' => 'appel_ia:' . $profil]);
            if ($this->appelsDepuis($profil, $debutDeJournee) >= $plafond) {
                return null;
            }
            $id = Uuid::v7()->toRfc4122();
            $this->connexion->insert('appel_ia', ['id' => $id, 'profil' => $profil, 'appele_le' => $appeleLe->format('c'), 'taille_entree' => $tailleEntree, 'duree_ms' => 0, 'resultat' => 'en_cours']);

            return $id;
        });
    }

    public function terminer(string $reservation, int $dureeMs, string $resultat): void
    {
        $this->connexion->update('appel_ia', ['duree_ms' => $dureeMs, 'resultat' => $resultat], ['id' => $reservation]);
    }
}
