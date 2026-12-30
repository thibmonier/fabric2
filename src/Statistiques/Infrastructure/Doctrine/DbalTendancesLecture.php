<?php

declare(strict_types=1);

// Story: US-035

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\TendancesLecture;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Une seule requête pour tous les projets et tous les jours ; le choix du dernier fait de chaque semaine se fait en mémoire (au plus 8 × 7 faits par projet). */
#[AsAlias(TendancesLecture::class)]
final readonly class DbalTendancesLecture implements TendancesLecture
{
    private const int FENETRE_JOURS = 7;

    public function __construct(private Connection $connexion) {}

    public function atterrissages(array $projetIds, array $jours): array
    {
        if ([] === $projetIds || [] === $jours) {
            return [];
        }
        $debut = min($jours)->modify('-' . (self::FENETRE_JOURS - 1) . ' days');
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT projet_id, jour, consomme_jours, raf_jours FROM fait_quotidien_projet
             WHERE projet_id IN (:projets) AND jour BETWEEN :debut AND :fin AND raf_jours IS NOT NULL ORDER BY jour',
            ['projets' => $projetIds, 'debut' => $debut->format('Y-m-d'), 'fin' => max($jours)->format('Y-m-d')],
            ['projets' => ArrayParameterType::STRING],
        );
        $faits = [];
        foreach ($lignes as $ligne) {
            $faits[self::texte($ligne['projet_id'])][self::texte($ligne['jour'])] = Quantite::depuis(self::texte($ligne['consomme_jours']))->plus(Quantite::depuis(self::texte($ligne['raf_jours'])));
        }

        return $this->parJour($faits, $jours);
    }

    /**
     * @param array<string, array<string, Quantite>> $faits
     * @param list<\DateTimeImmutable>               $jours
     *
     * @return array<string, array<string, Quantite>>
     */
    private function parJour(array $faits, array $jours): array
    {
        $resultat = [];
        foreach ($faits as $projet => $parDate) {
            foreach ($jours as $jour) {
                $fait = $this->dernierFait($parDate, $jour);
                if (null !== $fait) {
                    $resultat[$projet][$jour->format('Y-m-d')] = $fait;
                }
            }
        }

        return $resultat;
    }

    /** @param array<string, Quantite> $parDate */
    private function dernierFait(array $parDate, \DateTimeImmutable $jour): ?Quantite
    {
        for ($i = 0; $i < self::FENETRE_JOURS; ++$i) {
            $date = $jour->modify('-' . $i . ' days')->format('Y-m-d');
            if (isset($parDate[$date])) {
                return $parDate[$date];
            }
        }

        return null;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : '';
    }
}
