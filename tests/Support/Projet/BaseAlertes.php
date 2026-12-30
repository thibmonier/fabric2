<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/** Alertes insérées en SQL pour les tests d'écran et d'API : le recalcul n'est pas l'objet de ces tests. */
final class BaseAlertes
{
    public function __construct(private readonly Connection $connexion) {}

    public function ouvrir(string $projetId, string $regle, string $niveau, string $ouverteLe, string $valeur = '12.50', string $seuil = '10.00', string $unite = 'pct', ?string $closeLe = null): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('alerte', [
            'id' => $id,
            'projet_id' => $projetId,
            'echeance_id' => null,
            'regle' => $regle,
            'niveau' => $niveau,
            'ouverte_le' => $ouverteLe . 'T09:00:00+01:00',
            'close_le' => null === $closeLe ? null : $closeLe . 'T09:00:00+01:00',
            'valeur' => $valeur,
            'seuil' => $seuil,
            'unite' => $unite,
            'detail' => 'Atterrissage à 360,00 j pour 320,00 j de budget révisé.',
        ]);

        return $id;
    }

    /**
     * Huit alertes sur deux projets : 3 critiques et 5 à surveiller, de dates distinctes.
     *
     * @return list<string> identifiants dans l'ordre de gravité puis d'ancienneté
     */
    public function huit(string $projetA, string $projetB): array
    {
        $ouvertes = [
            [$projetA, 'derive_budget', 'rouge', '2027-01-03'],
            [$projetB, 'consomme_superieur_budget', 'rouge', '2027-01-08'],
            [$projetA, 'reste_a_faire_ancien', 'rouge', '2027-01-12'],
            [$projetB, 'derive_budget', 'orange', '2027-01-02'],
            [$projetA, 'point_hebdo_manquant', 'orange', '2027-01-06'],
            [$projetB, 'reste_a_faire_ancien', 'orange', '2027-01-09'],
            [$projetB, 'point_hebdo_manquant', 'orange', '2027-01-13'],
            [$projetA, 'consomme_superieur_budget', 'orange', '2027-01-15'],
        ];
        $ids = [];
        foreach ($ouvertes as [$projet, $regle, $niveau, $date]) {
            $ids[] = $this->ouvrir($projet, $regle, $niveau, $date);
        }

        return $ids;
    }
}
