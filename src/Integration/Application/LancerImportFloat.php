<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Application;

/** Message : lancer l'import des affectations depuis Float (Scheduler à 06:00, commande, API). Sans donnée : la source est fixée. */
final readonly class LancerImportFloat
{
    /** Heure locale (Europe/Paris) de l'import quotidien : lue par le Scheduler et par l'écran Imports. */
    public const string HEURE = '06:00';
    public const string FUSEAU = 'Europe/Paris';
}
