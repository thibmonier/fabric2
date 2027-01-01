<?php

declare(strict_types=1);

// Story: US-046, US-047

namespace App\Shared\Domain;

/** Libellé lisible d'un code de profil (« dev_back » → « Dév. back ») ; un code inconnu reste lisible (« chef-de-projet » → « Chef de projet »). */
final class LibelleProfil
{
    private const array CONNUS = [
        'dev_back' => 'Dév. back',
        'dev_front' => 'Dév. front',
        'dev' => 'Développeur',
        'qa' => 'QA',
        'ux' => 'UX / UI',
        'devops' => 'DevOps',
        'architecte' => 'Architecte',
        'testeur' => 'Testeur',
        'chef-de-projet' => 'Chef de projet',
    ];

    public static function de(string $code): string
    {
        return self::CONNUS[$code] ?? ucfirst(str_replace(['_', '-'], ' ', $code));
    }
}
