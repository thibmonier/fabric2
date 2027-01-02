<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Domain;

/**
 * Un écart entre les sources : pour une personne, un projet et une semaine passée, les jours planifiés fermes (Float) et les temps saisis (Everwin) diffèrent de plus que la tolérance (0,5 j, table `seuil`).
 * Les jours sont en centièmes. Le planifié sans temps reprend la règle de `TempsNonSaisis` (détail des temps, US-062) ; Integration ne dépend pas du module Projet (Deptrac), un test de parité garde les deux alignées.
 * La semaine en cours, celles à venir et celles au-delà des huit dernières ne sont pas attendues ; l'affectation provisoire ne compte pas (elle n'engage pas de temps).
 */
final readonly class EcartEntreSources
{
    public const int SEMAINES = 8;

    private function __construct(
        public FamilleEcart $famille,
        public string $collaborateurId,
        public string $projetId,
        public \DateTimeImmutable $semaine,
        public int $planifie,
        public int $saisi,
    ) {}

    /** @return ?self nul si la semaine n'est pas attendue ou si les sources concordent à la tolérance près (l'écart égal à la tolérance est ignoré) */
    public static function evaluer(string $collaborateurId, string $projetId, \DateTimeImmutable $semaine, int $planifie, int $saisi, int $tolerance, \DateTimeImmutable $aujourdhui): ?self
    {
        [$du, $au] = self::fenetre($aujourdhui);
        if ($semaine < $du || $semaine > $au) {
            return null;
        }
        $difference = $planifie - $saisi;
        if (abs($difference) <= $tolerance) {
            return null;
        }

        return new self($difference > 0 ? FamilleEcart::PlanifieSansTemps : FamilleEcart::TempsSansAffectation, $collaborateurId, $projetId, $semaine, $planifie, $saisi);
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable} le premier et le dernier lundi des huit semaines passées, sans la semaine de `aujourdhui` */
    public static function fenetre(\DateTimeImmutable $aujourdhui): array
    {
        $courant = self::lundi($aujourdhui);

        return [$courant->modify('-' . self::SEMAINES . ' weeks'), $courant->modify('-1 week')];
    }

    public static function lundi(\DateTimeImmutable $jour): \DateTimeImmutable
    {
        return $jour->setTime(0, 0)->modify('monday this week');
    }

    /** Écart en centièmes de jour, toujours positif. */
    public function ecart(): int
    {
        return abs($this->planifie - $this->saisi);
    }
}
