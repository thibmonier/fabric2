<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Csv;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Format commun en CSV (docs/format-commun.md) : UTF-8, séparateur « ; » seulement, décimales avec un point, 10 Mo au plus.
 * L'ordre des colonnes est libre et les colonnes en plus sont ignorées.
 */
#[AsAlias(SourceAdapter::class)]
final class CsvSourceAdapter implements SourceAdapter
{
    private const string SEPARATEUR = ';';
    /** Octets lus au plus par enregistrement : au-delà, le fichier est rejeté (mémoire bornée, pas de cellule géante). */
    private const int LONGUEUR_MAX_LIGNE = 65_536;

    public function verifier(string $emplacement, TypeObjet $type): void
    {
        if (!is_file($emplacement) || !is_readable($emplacement)) {
            throw FichierInvalide::illisible();
        }
        if (filesize($emplacement) > FichierInvalide::TAILLE_MAX_OCTETS) {
            throw FichierInvalide::tropVolumineux();
        }

        $fichier = $this->ouvrir($emplacement);
        try {
            $this->lireEnTetes($fichier, $type);
        } finally {
            fclose($fichier);
        }
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        $this->verifier($emplacement, $type);

        return new LotImport($source, $type, $this->lignes($emplacement, $type));
    }

    /** @return \Generator<int, LigneImport> */
    private function lignes(string $emplacement, TypeObjet $type): \Generator
    {
        $fichier = $this->ouvrir($emplacement);
        try {
            $entetes = $this->lireEnTetes($fichier, $type);
            $numero = 1;
            while (false !== ($cellules = $this->lireLigne($fichier))) {
                ++$numero;
                if ([null] === $cellules) {
                    continue;
                }
                yield new LigneImport($numero, $this->associer($entetes, $cellules));
            }
        } finally {
            fclose($fichier);
        }
    }

    /**
     * @param resource $fichier
     *
     * @return list<string|null>|false
     */
    private function lireLigne($fichier): array|false
    {
        $cellules = fgetcsv($fichier, self::LONGUEUR_MAX_LIGNE, self::SEPARATEUR, '"', '');
        foreach (false === $cellules ? [] : $cellules as $cellule) {
            // Une cellule qui remplit la lecture a été coupée : la ligne dépasse la limite.
            if (null !== $cellule && \strlen($cellule) >= self::LONGUEUR_MAX_LIGNE - 1) {
                throw FichierInvalide::ligneTropLongue();
            }
        }

        return $cellules;
    }

    /** @return resource */
    private function ouvrir(string $emplacement)
    {
        return fopen($emplacement, 'rb') ?: throw FichierInvalide::illisible();
    }

    /**
     * @param resource $fichier
     *
     * @return list<string>
     */
    private function lireEnTetes($fichier, TypeObjet $type): array
    {
        $cellules = $this->lireLigne($fichier);
        if (false === $cellules || [null] === $cellules) {
            throw FichierInvalide::illisible();
        }

        $entetes = array_map(static fn(?string $cellule): string => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cellule) ?? ''), $cellules);
        $this->exigerUtf8($entetes);
        $manquants = array_values(array_diff($type->entetes(), $entetes));
        if ([] !== $manquants) {
            throw FichierInvalide::enTetesManquants(...$manquants);
        }

        return $entetes;
    }

    /**
     * @param list<string>      $entetes
     * @param list<string|null> $cellules
     *
     * @return array<string, string>
     */
    private function associer(array $entetes, array $cellules): array
    {
        $valeurs = [];
        foreach ($entetes as $position => $entete) {
            $valeurs[$entete] = (string) ($cellules[$position] ?? '');
        }
        $this->exigerUtf8($valeurs);

        return $valeurs;
    }

    /** @param array<array-key, string> $textes */
    private function exigerUtf8(array $textes): void
    {
        foreach ($textes as $texte) {
            if (!mb_check_encoding($texte, 'UTF-8')) {
                throw FichierInvalide::nonUtf8();
            }
        }
    }
}
