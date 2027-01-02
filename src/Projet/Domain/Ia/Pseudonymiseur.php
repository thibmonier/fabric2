<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/**
 * Remplace les noms des personnes connues par leur code et masque les adresses e-mail, les liens, les téléphones et les suites de chiffres, avant tout envoi à un fournisseur d'IA.
 * Le prénom seul et le nom seul sont aussi remplacés (≥ 3 lettres), sans tenir compte de la casse ni des accents saisis en majuscule.
 *
 * shortcut: un nom absent du référentiel n'est pas détecté ; le chef de projet relit la proposition avant de la publier, à améliorer avec une détection d'entités nommées.
 */
final readonly class Pseudonymiseur
{
    private const int LONGUEUR_MIN = 3;

    /**
     * Coordonnées masquées avant les chiffres, dans cet ordre : un lien peut contenir une adresse, une adresse des chiffres.
     * shortcut: un numéro de neuf chiffres ou plus est pris pour un téléphone (un montant sans espace aussi), à affiner si l'IA en reçoit.
     *
     * @var array<string, string> motif => remplacement
     */
    private const array COORDONNEES = [
        '~(?:https?://|www\.)[^\s<>"\']+~iu' => '[lien]',
        '~[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.\p{L}{2,}~u' => '[e-mail]',
        '~(?<![\p{L}\p{N}])(?:\+|00)?\d(?:[ .\-]?\d){8,}(?![\p{L}\p{N}])~u' => '[téléphone]',
    ];

    /** @var array<string, string> terme (minuscules) => code, du plus long au plus court */
    private array $termes;

    /** @var array<string, string> code => nom affiché complet, du code le plus long au plus court (COL10 avant COL1) */
    private array $noms;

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
        $noms = [];
        foreach ($codesParNom as $nom => $code) {
            $noms[$code] ??= (string) $nom;
        }
        uksort($noms, static fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $this->noms = $noms;
    }

    /**
     * Opération inverse d'appliquer() pour la réponse du fournisseur : chaque code reprend le nom affiché. Une seule passe, donc un nom
     * qui contiendrait un autre code n'est pas remplacé deux fois ; « [nombre] » reste tel quel (les chiffres ne reviennent jamais).
     */
    public function restituer(string $texte): string
    {
        if ([] === $this->noms) {
            return $texte;
        }
        $motif = '/(?<![\p{L}\p{N}])(?:' . implode('|', array_map(static fn(string $code): string => preg_quote($code, '/'), array_keys($this->noms))) . ')(?![\p{L}\p{N}])/u';

        return preg_replace_callback($motif, fn(array $trouve): string => $this->noms[$trouve[0]] ?? $trouve[0], $texte) ?? $texte;
    }

    public function appliquer(string $texte): string
    {
        $texte = preg_replace(array_keys(self::COORDONNEES), array_values(self::COORDONNEES), $texte) ?? '';
        $texte = preg_replace('/\d+(?:[.,]\d+)*/u', '[nombre]', $texte) ?? '';
        foreach ($this->termes as $terme => $code) {
            $texte = preg_replace('/(?<![\p{L}\p{N}])' . preg_quote($terme, '/') . '(?![\p{L}\p{N}])/iu', $code, $texte) ?? '';
        }

        // Les chevrons sont neutralisés : un texte saisi ne peut ni fermer ni ouvrir les balises qui délimitent les sources de la consigne.
        return strtr($texte, ['<' => '‹', '>' => '›']);
    }
}
