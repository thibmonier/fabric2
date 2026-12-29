<?php

declare(strict_types=1);

// Story: US-022

namespace App\Statistiques\Application;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Atterrissage;
use App\Statistiques\Domain\ContratProjets;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\SourceFaits;

/**
 * Requête de l'écran : consommé et atterrissage à la fin de chaque semaine (dimanche) depuis le premier temps du projet, puis aujourd'hui.
 * Chaque point reprend les formules du Domain sur les données sources datées (temps jusqu'au jour, dernier reste à faire saisi avant la fin
 * du jour) : rien n'est interpolé, un reste à faire absent à une date laisse l'atterrissage vide. Le droit PROJET_VOIR est exigé par l'appelant.
 *
 * shortcut: deux requêtes par point (26 points au plus) ; à remplacer par la lecture des faits quotidiens quand ils seront alimentés chaque jour.
 */
final readonly class HistoriqueAtterrissageHandler
{
    private const int SEMAINES_MAX = 26;

    public function __construct(private SourceFaits $source, private ContratProjets $contrats, private Horloge $horloge) {}

    /** @throws ProjetIntrouvable */
    public function __invoke(string $projetId): HistoriqueAtterrissage
    {
        $contrat = $this->contrats->contrat($projetId) ?? throw ProjetIntrouvable::pourId($projetId);
        $budget = $contrat->budgetRevise ?? ($contrat->venduJours->estNul() ? null : $contrat->venduJours);

        return new HistoriqueAtterrissage($this->points($projetId), $budget);
    }

    /** @return list<PointAtterrissage> */
    private function points(string $projetId): array
    {
        $premier = $this->source->premierJourDeTemps($projetId);
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        if (null === $premier || $premier > $aujourdhui) {
            return [];
        }

        $points = [];
        foreach (array_slice($this->jours($premier, $aujourdhui), -self::SEMAINES_MAX) as $jour) {
            $sommes = $this->source->sommes($projetId, $jour) ?? throw ProjetIntrouvable::pourId($projetId);
            $points[] = new PointAtterrissage($jour, $sommes->consomme, Atterrissage::calculer($sommes->consomme, $sommes->resteAFaire));
        }

        return $points;
    }

    /** @return list<\DateTimeImmutable> les dimanches de la semaine du premier jour jusqu'à aujourd'hui (exclu), puis aujourd'hui */
    private function jours(\DateTimeImmutable $premier, \DateTimeImmutable $aujourdhui): array
    {
        $jours = [];
        for ($dimanche = $premier->modify('+' . (7 - (int) $premier->format('N')) . ' days'); $dimanche < $aujourdhui; $dimanche = $dimanche->modify('+7 days')) {
            $jours[] = $dimanche;
        }
        $jours[] = $aujourdhui;

        return $jours;
    }
}
