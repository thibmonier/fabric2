<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Csv;

use App\Integration\Domain\FichierInvalide;

/**
 * Export « people » de Float (ADR-015) : préambule, en-tête `Name,Role,…,Notes,` puis au plus 12 semaines « 28 Dec 2026 », lu en flux (un enregistrement en mémoire).
 * Le fichier n'est pas fiable : taille bornée, UTF-8 exigé, rien n'est évalué, et une erreur nomme la ligne sans jamais reproduire son contenu.
 */
final class FloatPeopleCsv
{
    private const int COLONNES_FIXES = 8;
    private const int SEMAINES_MAX = 12;
    private const int LIGNES_MAX = 200_000;
    private const int PREAMBULE_MAX = 10;
    /** Gardée en session avec le résumé du dépôt : bornée (audit sécurité du sprint 9). */
    public const int ORGANISATION_MAX = 200;
    private const int LONGUEUR_MAX_LIGNE = 65_536;
    private const string DATE_SEMAINE = '/^\d{2} [A-Z][a-z]{2} \d{4}$/';
    private const string DATE_EXPORT = '/\d{2} [A-Z][a-z]{2} \d{4} \d{1,2}:\d{2} (?:AM|PM)/';
    private const string FUSEAU = 'Europe/Paris';

    /** @throws FichierInvalide */
    public function entete(string $chemin): EnteteFloatPeople
    {
        $fichier = $this->ouvrir($chemin);
        try {
            return $this->lireEntete($fichier)[0];
        } finally {
            fclose($fichier);
        }
    }

    /**
     * @return \Generator<int, LignePeople>
     *
     * @throws FichierInvalide
     */
    public function lignes(string $chemin): \Generator
    {
        $fichier = $this->ouvrir($chemin);
        try {
            [, $colonnes, $numero] = $this->lireEntete($fichier);
            $nom = '';
            while (false !== ($cellules = $this->lireLigne($fichier))) {
                $this->limiter(++$numero);
                $ligne = $this->ligne($numero, $cellules, $colonnes, $nom);
                $nom = GenreLignePeople::Vide === $ligne->genre ? '' : $ligne->nom;
                yield $ligne;
            }
        } finally {
            fclose($fichier);
        }
    }

    /** @return resource */
    private function ouvrir(string $chemin)
    {
        if (!is_file($chemin) || !is_readable($chemin)) {
            throw FichierInvalide::illisible();
        }
        if (filesize($chemin) > FichierInvalide::TAILLE_MAX_OCTETS) {
            throw FichierInvalide::tropVolumineux();
        }

        return fopen($chemin, 'rb') ?: throw FichierInvalide::illisible();
    }

    /**
     * @param resource $fichier
     *
     * @return array{0: EnteteFloatPeople, 1: array<int, string>, 2: int} l'en-tête, les colonnes (position => lundi) et le numéro de la ligne d'en-tête
     */
    private function lireEntete($fichier): array
    {
        $organisation = '';
        $exporteLe = null;
        for ($numero = 1; $numero <= self::PREAMBULE_MAX; ++$numero) {
            $cellules = $this->lireLigne($fichier);
            if (false === $cellules) {
                break;
            }
            if ('Name' === trim((string) $cellules[0]) && 'Role' === trim((string) ($cellules[1] ?? ''))) {
                return $this->semaines($cellules, $organisation, $exporteLe, $numero);
            }
            $texte = trim(implode(' ', array_map(static fn(?string $c): string => (string) $c, $cellules)));
            $organisation = '' === $organisation ? mb_substr($texte, 0, self::ORGANISATION_MAX) : $organisation;
            $exporteLe ??= $this->dateExport($texte);
        }

        throw 1 === $numero ? FichierInvalide::illisible() : FichierInvalide::enTetePeopleAbsent();
    }

    /**
     * @param list<string|null> $cellules
     *
     * @return array{0: EnteteFloatPeople, 1: array<int, string>, 2: int}
     */
    private function semaines(array $cellules, string $organisation, ?\DateTimeImmutable $exporteLe, int $numero): array
    {
        if (!$exporteLe instanceof \DateTimeImmutable) {
            throw FichierInvalide::ligneFautive(1, 'la date d\'export du préambule (« 02 Jan 2027 10:21 AM ») est introuvable');
        }
        $colonnes = [];
        foreach ($cellules as $position => $cellule) {
            $libelle = trim((string) $cellule);
            if ($position >= self::COLONNES_FIXES - 1 && 1 === preg_match(self::DATE_SEMAINE, $libelle)) {
                $colonnes[$position] = $this->lundi($libelle);
            }
        }
        if ([] === $colonnes) {
            throw FichierInvalide::enTetePeopleAbsent();
        }
        if (\count($colonnes) > self::SEMAINES_MAX) {
            throw FichierInvalide::tropDeSemaines();
        }

        return [new EnteteFloatPeople($organisation, $exporteLe, array_values($colonnes)), $colonnes, $numero];
    }

    private function lundi(string $libelle): string
    {
        $date = \DateTimeImmutable::createFromFormat('!d M Y', $libelle);
        if (false === $date || $date->format('d M Y') !== $libelle || '1' !== $date->format('N')) {
            throw FichierInvalide::semaineNonLundi($libelle);
        }

        return $date->format('Y-m-d');
    }

    private function dateExport(string $texte): ?\DateTimeImmutable
    {
        if (1 !== preg_match(self::DATE_EXPORT, $texte, $trouvee)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!d M Y h:i A', $trouvee[0], new \DateTimeZone(self::FUSEAU));

        return false === $date ? null : $date;
    }

    /**
     * @param list<string|null>  $cellules
     * @param array<int, string> $colonnes
     */
    private function ligne(int $numero, array $cellules, array $colonnes, string $nomCourant): LignePeople
    {
        $textes = array_map(static fn(?string $c): string => trim((string) $c), $cellules);
        $fixes = array_pad(\array_slice($textes, 0, self::COLONNES_FIXES), self::COLONNES_FIXES, '');
        $heures = $this->heures($numero, $textes, $colonnes);
        if ('' === implode('', $textes)) {
            return new LignePeople($numero, GenreLignePeople::Vide, '', '', '', []);
        }
        $etiquette = $this->etiquette($fixes);
        $nom = null === $etiquette && '' !== $fixes[0] ? $fixes[0] : $nomCourant;

        return new LignePeople($numero, $this->genre($etiquette, $fixes), $nom, $fixes[5], $fixes[4], $heures);
    }

    /** @param list<string> $fixes */
    private function etiquette(array $fixes): ?string
    {
        foreach ($fixes as $texte) {
            if (\in_array(strtoupper($texte), ['SCHEDULED', 'CAPACITY'], true)) {
                return strtoupper($texte);
            }
        }

        return null;
    }

    /** @param list<string> $fixes */
    private function genre(?string $etiquette, array $fixes): GenreLignePeople
    {
        return match (true) {
            'SCHEDULED' === $etiquette => GenreLignePeople::Planifie,
            'CAPACITY' === $etiquette => GenreLignePeople::Capacite,
            '' !== $fixes[6] => GenreLignePeople::Absence,
            '' !== $fixes[4] => GenreLignePeople::Affectation,
            default => GenreLignePeople::Autre,
        };
    }

    /**
     * @param list<string>       $textes
     * @param array<int, string> $colonnes
     *
     * @return array<string, float>
     */
    private function heures(int $numero, array $textes, array $colonnes): array
    {
        $heures = [];
        foreach ($colonnes as $position => $lundi) {
            $texte = $textes[$position] ?? '';
            if ('' === $texte) {
                continue;
            }
            if (1 !== preg_match('/^\d{1,5}(?:\.\d{1,2})?$/', $texte)) {
                throw FichierInvalide::ligneFautive($numero, \sprintf('heures illisibles pour la semaine du %s', (new \DateTimeImmutable($lundi))->format('d/m/Y')));
            }
            if ((float) $texte > 0.0) {
                $heures[$lundi] = (float) $texte;
            }
        }

        return $heures;
    }

    private function limiter(int $numero): void
    {
        if ($numero > self::LIGNES_MAX) {
            throw FichierInvalide::tropDeLignes();
        }
    }

    /**
     * @param resource $fichier
     *
     * @return list<string|null>|false
     */
    private function lireLigne($fichier): array|false
    {
        $cellules = fgetcsv($fichier, self::LONGUEUR_MAX_LIGNE, ',', '"', '');
        if (false === $cellules) {
            return false;
        }
        $cellules[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cellules[0]);
        foreach ($cellules as $cellule) {
            if (null !== $cellule && \strlen($cellule) >= self::LONGUEUR_MAX_LIGNE - 1) {
                throw FichierInvalide::ligneTropLongue();
            }
            if (null !== $cellule && !mb_check_encoding($cellule, 'UTF-8')) {
                throw FichierInvalide::nonUtf8();
            }
        }

        return $cellules;
    }
}
