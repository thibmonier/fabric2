<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Application\PreparerPoint;

/**
 * Texte de la note publiée quand le directeur valide sa sélection : un titre, puis une ligne par élément retenu (texte tel
 * que corrigé) avec la mention de sa source. Texte brut : le fil échappe tout et n'affiche aucun lien HTML.
 *
 * @phpstan-type ElementVue array{type: string, texte: string, sourceType: string, sourceId?: string, sourceDate: string, sourceAuteur: string, sourceLibelle: string}
 */
final class OrdreDuJour
{
    public const string TITRE = 'Ordre du jour du point CP / DP';

    private const array TYPES = ['decision' => 'Décision', 'action' => 'Action', 'risque' => 'Risque', 'arbitrage' => 'Arbitrage', 'point' => 'Point'];

    /** @param list<ElementVue> $elements */
    public static function texte(array $elements): string
    {
        $lignes = array_map(static fn(array $e): string => \sprintf('- %s : %s (source : %s)', self::TYPES[$e['type']] ?? 'Point', self::aplatir($e['texte']), self::source($e)), $elements);

        return implode("\n", [self::TITRE, ...$lignes]);
    }

    /** @param ElementVue $element */
    private static function source(array $element): string
    {
        if ('risque' === $element['sourceType']) {
            return '' === $element['sourceLibelle'] ? 'risque' : \sprintf('risque « %s »', self::aplatir($element['sourceLibelle']));
        }
        $details = array_filter([
            '' === $element['sourceDate'] ? null : 'du ' . $element['sourceDate'],
            '' === $element['sourceAuteur'] ? null : $element['sourceAuteur'],
        ]);

        return 'note' . ([] === $details ? '' : ' ' . implode(', ', $details));
    }

    private static function aplatir(string $texte): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texte));
    }
}
