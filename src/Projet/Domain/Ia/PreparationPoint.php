<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/**
 * Proposition de l'IA pour le point CP / DP : jamais une donnée établie, rien n'est publié sans la validation du directeur.
 * Règle pure de validation : un élément n'est gardé que s'il cite une source de la consigne (donc du projet, de son périmètre) ;
 * les autres, et ceux au-delà de dix, sont écartés et comptés.
 */
final readonly class PreparationPoint
{
    public const int ELEMENTS_MAX = 10;
    public const int TEXTE_MAX = 300;
    public const string ETAT = 'proposition_a_valider';
    public const string LIBELLE = 'Proposition de l\'IA, non validée';

    /** @param list<ElementPreparation> $elements */
    public function __construct(public array $elements, public int $ecartes, public bool $simulation) {}

    public static function vide(bool $simulation): self
    {
        return new self([], 0, $simulation);
    }

    /** @throws FournisseurIndisponible réponse qui n'est pas un tableau JSON (le message ne cite jamais son contenu) */
    public static function depuisReponse(string $reponse, ConsignePreparationPoint $consigne, bool $simulation): self
    {
        $elements = [];
        $ecartes = 0;
        foreach (self::lire($reponse) as $brut) {
            $element = self::element($brut, $consigne);
            if (null === $element || \count($elements) >= self::ELEMENTS_MAX) {
                ++$ecartes;

                continue;
            }
            $elements[] = $element;
        }

        return new self($elements, $ecartes, $simulation);
    }

    /** @return list<mixed> */
    private static function lire(string $reponse): array
    {
        $debut = strpos($reponse, '[');
        $fin = strrpos($reponse, ']');
        $json = false === $debut || false === $fin || $fin < $debut ? null : json_decode(substr($reponse, $debut, $fin - $debut + 1), true);

        return \is_array($json) && array_is_list($json) ? $json : throw new FournisseurIndisponible('La réponse du fournisseur d\'IA est illisible.');
    }

    private static function element(mixed $brut, ConsignePreparationPoint $consigne): ?ElementPreparation
    {
        if (!\is_array($brut) || !\is_string($brut['type'] ?? null) || !\is_string($brut['texte'] ?? null) || !\is_string($brut['source'] ?? null)) {
            return null;
        }
        $type = TypeElementPreparation::tryFrom($brut['type']);
        $texte = trim($brut['texte']);
        $source = $consigne->source(trim($brut['source']));
        if (null === $type || '' === $texte || null === $source) {
            return null;
        }

        return new ElementPreparation($type, mb_substr($consigne->restituer($texte), 0, self::TEXTE_MAX), $source);
    }
}
