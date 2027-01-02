<?php

declare(strict_types=1);

// Story: US-068

namespace App\Shared\Presentation;

/** Avertissement commun de la coque quand des sources sont indisponibles (FR-055) : la phrase vient d'ici, le gabarit ne fait que l'afficher. */
final readonly class BandeauSourcesVue
{
    public function __construct(public string $titre, public string $detail, public bool $versImports) {}

    /**
     * @param list<FraicheurSourceVue> $indisponibles
     * @param list<FraicheurSourceVue> $toutes
     */
    public static function pourIndisponibles(array $indisponibles, array $toutes): ?self
    {
        if ([] === $indisponibles) {
            return null;
        }
        // La plus ancienne dernière valeur d'abord : c'est la source qui manque depuis le plus longtemps.
        usort($indisponibles, static fn(FraicheurSourceVue $a, FraicheurSourceVue $b): int => ($a->derniereLe?->getTimestamp() ?? 0) <=> ($b->derniereLe?->getTimestamp() ?? 0));
        if (1 === \count($indisponibles)) {
            $detail = trim(\sprintf('%s. Les chiffres issus de %s sont les dernières valeurs connues%s', $indisponibles[0]->phrase(), $indisponibles[0]->libelle, self::reste($toutes)));

            return new self(self::titreUnique($indisponibles[0]), $detail . ('' === self::reste($toutes) ? '.' : ''), false);
        }
        $motifs = array_map(static fn(FraicheurSourceVue $s): string => \sprintf('%s : %s', $s->libelle, $s->motif()), $indisponibles);

        return new self(self::titreMultiple($indisponibles), implode('. ', $motifs) . '. Les chiffres affichent les dernières valeurs connues de chaque source.', false);
    }

    /** @param list<FraicheurSourceVue> $sansDonnee */
    public static function pourSansDonnee(array $sansDonnee): ?self
    {
        if ([] === $sansDonnee) {
            return null;
        }
        $noms = implode(' et ', array_map(static fn(FraicheurSourceVue $s): string => $s->libelle, $sansDonnee));

        return new self(
            'Aucune donnée importée depuis ' . $noms,
            'Aucun import n’a abouti pour ' . (1 === \count($sansDonnee) ? 'cette source' : 'ces sources') . ' : les chiffres qui en dépendent restent vides.',
            true,
        );
    }

    private static function titreUnique(FraicheurSourceVue $source): string
    {
        $phrase = \sprintf('la source %s est indisponible', $source->libelle);

        return null === $source->dateEnToutesLettres() ? ucfirst($phrase) : \sprintf('Valeurs au %s : %s', $source->dateEnToutesLettres(), $phrase);
    }

    /** @param list<FraicheurSourceVue> $sources */
    private static function titreMultiple(array $sources): string
    {
        $nombre = [2 => 'Deux', 3 => 'Trois'][\count($sources)] ?? (string) \count($sources);
        $valeurs = array_map(static fn(FraicheurSourceVue $s): string => null === $s->jour() ? $s->libelle . ' (aucune valeur)' : \sprintf('%s (%s)', 'au ' . $s->jour(), $s->libelle), $sources);

        return \sprintf('%s sources sont indisponibles : valeurs %s', $nombre, implode(' et ', $valeurs));
    }

    /** @param list<FraicheurSourceVue> $toutes */
    private static function reste(array $toutes): string
    {
        $aJour = array_values(array_filter($toutes, static fn(FraicheurSourceVue $s): bool => $s->disponible && !$s->aucunImport()));

        return [] === $aJour ? '' : \sprintf(' ; ceux d’%s sont à jour.', implode(' et d’', array_map(static fn(FraicheurSourceVue $s): string => $s->libelle, $aJour)));
    }
}
