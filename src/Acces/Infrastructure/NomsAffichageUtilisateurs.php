<?php

declare(strict_types=1);

// Story: US-031, US-032, US-038

namespace App\Acces\Infrastructure;

use App\Acces\Domain\UtilisateurRepository;
use App\Shared\Application\NomsAffichage;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Les noms viennent des profils du module Acces : les autres modules ne les lisent que par le port `NomsAffichage`. */
#[AsAlias(NomsAffichage::class)]
final readonly class NomsAffichageUtilisateurs implements NomsAffichage
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    public function nom(string $code): string
    {
        return $this->utilisateurs->parCode($code)->nom ?? self::depuisLeCode($code);
    }

    // shortcut : sans profil simulé, le nom est déduit du code (« sasha-cp » devient « Sasha »), à remplacer par le nom de l'outil source quand il sera importé.
    private static function depuisLeCode(string $code): string
    {
        $mots = explode('-', $code);
        if (\count($mots) > 1 && \in_array(end($mots), ['cp', 'dp', 'admin'], true)) {
            array_pop($mots);
        }

        return implode(' ', array_map(ucfirst(...), $mots));
    }
}
