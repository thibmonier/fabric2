<?php

declare(strict_types=1);

// Story: US-035

namespace App\Statistiques\Application;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\TendancesLecture;

/**
 * Colonne « 8 semaines » des écrans : l'atterrissage de chaque projet à la fin des 7 dernières semaines (dimanche), puis aujourd'hui.
 * Lu dans les faits quotidiens en une requête pour tous les projets ; un point sans fait reste nul (tiret à l'écran), jamais inventé.
 * Le droit de voir ces projets est exigé par l'appelant (liste du périmètre).
 */
final readonly class TendancesAtterrissageHandler
{
    public const int POINTS = 8;

    public function __construct(private TendancesLecture $lecture, private Horloge $horloge) {}

    /**
     * @param list<string> $projetIds
     *
     * @return array<string, list<?string>> projet => 8 atterrissages en jours (texte à 2 décimales), du plus ancien au plus récent
     */
    public function __invoke(array $projetIds): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $jours = $this->jours();
        $lus = $this->lecture->atterrissages($projetIds, $jours);
        $series = [];
        foreach ($projetIds as $id) {
            $series[$id] = array_map(static fn(\DateTimeImmutable $jour): ?string => ($lus[$id][$jour->format('Y-m-d')] ?? null)?->enTexte(), $jours);
        }

        return $series;
    }

    /** @return list<\DateTimeImmutable> */
    private function jours(): array
    {
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $dimanche = $aujourdhui->modify('last sunday');
        $jours = [$aujourdhui];
        for ($i = 0; $i < self::POINTS - 1; ++$i) {
            array_unshift($jours, $dimanche->modify('-' . $i . ' weeks'));
        }

        return $jours;
    }
}
