<?php

declare(strict_types=1);

// Story: US-022

namespace App\Integration\Infrastructure\Fixtures;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Restes à faire de démonstration : un par semaine, le vendredi à 16 h, sur les dix semaines qui précèdent la semaine de chargement, pour que la courbe
 * d'atterrissage ait une histoire. L'atterrissage de chaque semaine glisse de la dérive du début vers la dérive finale du projet (en centièmes de %),
 * le reste à faire en est déduit du consommé de la semaine : il reste cohérent avec les temps quel que soit leur détail.
 * Un projet à reste à faire « ancien » arrête ses saisies à la semaine indiquée (0 à 9) : son atterrissage final porte alors sur ce dernier reste.
 */
final readonly class HistoriqueResteAFaire
{
    private const int SEMAINES = 10;
    /** @var array<string, array{int, int, int}> code projet => dérive du début, dérive finale (centièmes de %), dernière semaine saisie */
    private const array PLAN = [
        'PRJ-001' => [-300, -170, 9], 'PRJ-002' => [100, 640, 9], 'PRJ-003' => [-200, 1110, 9],
        'PRJ-004' => [-50, -180, 9], 'PRJ-005' => [200, 750, 9], 'PRJ-006' => [-100, -270, 9],
        'PRJ-007' => [100, 0, 9], 'PRJ-008' => [300, 1180, 9], 'PRJ-009' => [-300, 460, 7],
        'PRJ-010' => [50, -180, 9], 'PRJ-011' => [0, 1110, 9], 'PRJ-012' => [50, 200, 9],
    ];

    public function __construct(private Connection $connexion) {}

    public function saisir(\DateTimeImmutable $maintenant): void
    {
        $lundi = $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('monday this week')->setTime(0, 0);
        foreach (self::PLAN as $code => $plan) {
            $projet = $this->connexion->fetchNumeric('SELECT id, chef_projet_code FROM projet WHERE code = :code', ['code' => $code]);
            if (false !== $projet && \is_string($projet[0]) && \is_string($projet[1])) {
                $this->projet($projet[0], $projet[1], $lundi, $plan);
            }
        }
    }

    /** @param array{int, int, int} $plan dérive du début, dérive finale, dernière semaine saisie */
    private function projet(string $projet, string $saisiPar, \DateTimeImmutable $lundi, array $plan): void
    {
        [$debut, $fin, $derniere] = $plan;
        $lots = $this->connexion->fetchAllAssociative('SELECT id, libelle FROM lot WHERE projet_id = :p ORDER BY libelle', ['p' => $projet]);
        $vendu = $this->nombre('SELECT SUM(budget_jours) FROM lot WHERE projet_id = :p', ['p' => $projet]);
        $consomme = fn(int $semaine): float => $this->nombre('SELECT COALESCE(SUM(jours), 0) FROM temps WHERE projet_id = :p AND jour <= :j', ['p' => $projet, 'j' => $this->vendredi($lundi, $semaine)->format('Y-m-d')]);
        $final = $consomme(self::SEMAINES - 1);
        $atterrissageFinal = $vendu * (1 + $fin / 10000);
        // Dernier reste saisi : il ferme l'atterrissage final avec le consommé de la fin ; avant lui, l'atterrissage suit sa trajectoire.
        $dernierReste = $atterrissageFinal - $final;
        $cible = $consomme($derniere) + $dernierReste;
        for ($semaine = 0; $semaine <= $derniere; ++$semaine) {
            $atterrissage = $derniere === $semaine ? $cible : $this->trajectoire($vendu, $debut, $cible, $semaine, $derniere);
            $reste = $derniere === $semaine ? $dernierReste : max(0.0, $atterrissage - $consomme($semaine));
            $this->poser($lots, $saisiPar, $this->vendredi($lundi, $semaine)->setTime(16, 0), $reste);
        }
    }

    /** @param array<string, string> $parametres */
    private function nombre(string $sql, array $parametres): float
    {
        $valeur = $this->connexion->fetchOne($sql, $parametres);

        return is_numeric($valeur) ? (float) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }

    private function trajectoire(float $vendu, int $debut, float $cible, int $semaine, int $derniere): float
    {
        $depart = $vendu * (1 + $debut / 10000);
        $avancement = ($semaine / $derniere) ** 1.3;
        // Petite oscillation déterministe : une courbe qui vit, sans hasard (le chargement reste reproductible).
        return $depart + ($cible - $depart) * $avancement + 0.004 * $vendu * sin($semaine * 1.7) * ($semaine > 0 ? 1 : 0);
    }

    /** Vendredi de la semaine $semaine (0 = la plus ancienne des dix, 9 = la semaine qui précède celle du chargement). */
    private function vendredi(\DateTimeImmutable $lundi, int $semaine): \DateTimeImmutable
    {
        return $lundi->modify(\sprintf('%+d weeks', $semaine - self::SEMAINES))->modify('+4 days');
    }

    /** @param list<array<string, mixed>> $lots le reste à faire va au dernier lot (Réalisation) ; Cadrage, terminé, est à zéro */
    private function poser(array $lots, string $saisiPar, \DateTimeImmutable $saisiLe, float $reste): void
    {
        foreach ($lots as $lot) {
            $this->connexion->insert('reste_a_faire', [
                'id' => Uuid::v7()->toRfc4122(),
                'lot_id' => $lot['id'],
                'jours' => 'Réalisation' === $lot['libelle'] ? number_format($reste, 2, '.', '') : '0.00',
                'commentaire' => 'Reste à faire de démonstration',
                'saisi_par' => $saisiPar,
                'saisi_le' => $saisiLe->format('Y-m-d H:i:sP'),
            ]);
        }
    }
}
