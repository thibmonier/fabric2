<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013

namespace App\Projet\Domain;

/**
 * Point hebdomadaire d'un projet : un seul par semaine (le lundi la désigne). Les chiffres sont figés à l'enregistrement,
 * pour que le point relu des semaines plus tard montre ce que le chef de projet avait sous les yeux.
 */
final readonly class PointHebdo
{
    public function __construct(
        public string $id,
        public string $projetId,
        public \DateTimeImmutable $semaine,
        public ?string $synthese,
        public StatutGlobal $statutGlobal,
        public Cotations $cotations,
        public ?SuiviJalon $jalon,
        public ?string $consommeJours,
        public ?string $resteAFaireJours,
        public ?string $atterrissageJours,
        public string $saisiPar,
        public \DateTimeImmutable $saisiLe,
    ) {}

    /** Le lundi (à minuit, fuseau de Paris) de la semaine de l'instant donné. */
    public static function lundiDe(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        $jour = new \DateTimeImmutable($instant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));

        return $jour->modify('monday this week');
    }
}
