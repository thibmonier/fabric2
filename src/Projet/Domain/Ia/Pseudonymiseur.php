<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/**
 * Remplace les noms des personnes connues par leur code et masque les suites de chiffres, avant tout envoi à un fournisseur d'IA.
 * Le prénom seul et le nom seul sont aussi remplacés (≥ 3 lettres), sans tenir compte de la casse ni des accents saisis en majuscule.
 *
 * shortcut: un nom absent du référentiel n'est pas détecté ; le chef de projet relit la proposition avant de la publier, à améliorer avec une détection d'entités nommées.
 */
final readonly class Pseudonymiseur
{
    private const int LONGUEUR_MIN = 3;

    /** @var array<string, string> terme (minuscules) => code, du plus long au plus court */
    private array $termes;

    /** @param array<string, string> $codesParNom nom affiché => code */
    public function __construct(array $codesParNom)
    {
        $termes = [];
        foreach ($codesParNom as $nom => $code) {
            $termes[mb_strtolower($nom)] = $code;
            foreach (preg_split('/[\s\-]+/u', $nom) ?: [] as $morceau) {
                mb_strlen($morceau) >= self::LONGUEUR_MIN && $termes[mb_strtolower($morceau)] ??= $code;
            }
        }
        uksort($termes, static fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $this->termes = $termes;
    }

    public function appliquer(string $texte): string
    {
        $texte = preg_replace('/\d+(?:[.,]\d+)*/u', '[nombre]', $texte) ?? '';
        foreach ($this->termes as $terme => $code) {
            $texte = preg_replace('/(?<![\p{L}\p{N}])' . preg_quote($terme, '/') . '(?![\p{L}\p{N}])/iu', $code, $texte) ?? '';
        }

        return $texte;
    }
}
