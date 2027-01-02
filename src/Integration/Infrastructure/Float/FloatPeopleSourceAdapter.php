<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Csv\FloatPeopleCsv;
use App\Integration\Infrastructure\Csv\GenreLignePeople;
use App\Integration\Infrastructure\Csv\LignePeople;

/**
 * Export « people » de Float (ADR-015) → lignes « affectations » ou « absences » du format commun, une par personne, projet et semaine.
 * Un export alimente les deux types : il se dépose une fois par type. Les noms (personne, « Client / Projet ») sont les clés de la source : les correspondances
 * (US-004) les relient, un nom inconnu devient une anomalie par l'écrivain, jamais un objet créé. SCHEDULED contrôle la somme des heures lues ; CAPACITY est ignorée.
 */
final readonly class FloatPeopleSourceAdapter implements SourceAdapter
{
    // shortcut: journée de 8 h fixe, comme FloatSourceAdapter, à rendre configurable si la finance l'exige.
    private const float HEURES_PAR_JOUR = 8.0;
    /** Tolérance sur le total planifié : les heures de l'export ont deux décimales au plus. */
    private const float TOLERANCE_HEURES = 0.005;
    /** Colonne `cle_reference` de l'anomalie : au-delà, la clé ne pourrait plus être reliée à l'écran Correspondances. */
    private const int CLE_MAX = 100;

    public function __construct(private FloatPeopleCsv $csv = new FloatPeopleCsv()) {}

    public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void
    {
        if (!\in_array($type, [TypeObjet::Affectations, TypeObjet::Absences], true)) {
            throw FichierInvalide::typeInconnu($type->value);
        }
        $this->csv->entete($emplacement);
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        $this->verifier($emplacement, $type);

        return new LotImport($source, $type, $this->lignes($emplacement, $type), $this->csv->entete($emplacement)->exporteLe);
    }

    /** @return \Generator<int, LigneImport> */
    private function lignes(string $emplacement, TypeObjet $type): \Generator
    {
        $bloc = [];
        $orphelins = [];
        foreach ($this->csv->lignes($emplacement) as $ligne) {
            if ([] !== $bloc && ($ligne->nom !== $bloc[0]->nom || GenreLignePeople::Vide === $ligne->genre)) {
                yield from $this->bloc($bloc, $type, $orphelins);
                $bloc = [];
            }
            if (GenreLignePeople::Vide !== $ligne->genre) {
                $bloc[] = $ligne;
            }
        }
        // Les orphelins restants suivent le dernier bloc de personne et n'ont pas d'heures : pied de page de l'export, ignoré sans anomalie.
        yield from $this->bloc($bloc, $type, $orphelins);
    }

    /**
     * Un bloc sans affectation, absence ni ligne de contrôle et sans heures est un orphelin : il n'est signalé que si un bloc de personne le suit.
     *
     * @param list<LignePeople> $bloc
     * @param list<int>         $orphelins numéros des lignes orphelines en attente (par référence)
     *
     * @return \Generator<int, LigneImport>
     */
    private function bloc(array $bloc, TypeObjet $type, array &$orphelins): \Generator
    {
        if ([] === $bloc) {
            return;
        }
        if ($this->estOrphelin($bloc)) {
            $orphelins[] = $bloc[0]->numero;

            return;
        }
        if ($this->estUnePersonne($bloc)) {
            foreach (TypeObjet::Affectations === $type ? $orphelins : [] as $numero) {
                yield $this->constat($numero, TypeAnomalie::Format, 'ligne sans projet, sans absence et sans heures, suivie d\'autres personnes');
            }
            $orphelins = [];
        }
        yield from $this->personne($bloc, $type);
    }

    /** @param list<LignePeople> $bloc */
    private function estOrphelin(array $bloc): bool
    {
        foreach ($bloc as $ligne) {
            if (GenreLignePeople::Autre !== $ligne->genre || [] !== $ligne->heures) {
                return false;
            }
        }

        return true;
    }

    /** @param list<LignePeople> $bloc */
    private function estUnePersonne(array $bloc): bool
    {
        foreach ($bloc as $ligne) {
            if (GenreLignePeople::Autre !== $ligne->genre) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<LignePeople> $bloc les lignes d'une personne
     *
     * @return \Generator<int, LigneImport>
     */
    private function personne(array $bloc, TypeObjet $type): \Generator
    {
        if ([] === $bloc) {
            return;
        }
        yield from TypeObjet::Absences === $type ? $this->absences($bloc) : $this->affectations($bloc);
    }

    /**
     * @param list<LignePeople> $bloc
     *
     * @return \Generator<int, LigneImport>
     */
    private function affectations(array $bloc): \Generator
    {
        $parProjet = [];
        foreach ($bloc as $ligne) {
            if (GenreLignePeople::Affectation === $ligne->genre) {
                yield from $this->projetTropLong($ligne);
                $cle = '' === $ligne->client ? $ligne->projet : $ligne->client . ' / ' . $ligne->projet;
                $parProjet[$cle] = $this->cumuler($parProjet[$cle] ?? [$ligne->numero, []], $ligne->heures);
            } elseif (GenreLignePeople::Autre === $ligne->genre && [] !== $ligne->heures) {
                yield $this->constat($ligne->numero, TypeAnomalie::Format, 'ligne avec des heures, mais sans projet ni absence');
            }
        }
        foreach ($parProjet as $projet => [$numero, $heures]) {
            foreach ($heures as $lundi => $h) {
                yield from $this->ligneAffectation($numero, $bloc[0]->nom, (string) $projet, $lundi, $h);
            }
        }
        yield from $this->totauxIncoherents($bloc);
    }

    /** @return \Generator<int, LigneImport> */
    private function projetTropLong(LignePeople $ligne): \Generator
    {
        if (mb_strlen($ligne->nom) > self::CLE_MAX || mb_strlen($ligne->client . ' / ' . $ligne->projet) > self::CLE_MAX) {
            yield $this->constat($ligne->numero, TypeAnomalie::Format, 'nom de personne ou de projet trop long pour une correspondance (100 caractères au plus)');
        }
    }

    /** @return \Generator<int, LigneImport> */
    private function ligneAffectation(int $numero, string $nom, string $projet, string $lundi, float $heures): \Generator
    {
        $jours = $this->jours($heures);
        if ('0.00' === $jours || mb_strlen($nom) > self::CLE_MAX || mb_strlen($projet) > self::CLE_MAX) {
            return;
        }
        yield new LigneImport($numero, ['cle_source' => $this->cle([$nom, $projet, $lundi]), 'collaborateur' => $nom, 'projet' => $projet, 'semaine' => $lundi, 'jours' => $jours, 'nature' => 'ferme']);
    }

    /**
     * @param list<LignePeople> $bloc
     *
     * @return \Generator<int, LigneImport>
     */
    private function absences(array $bloc): \Generator
    {
        $cumul = [0, []];
        foreach ($bloc as $ligne) {
            if (GenreLignePeople::Absence === $ligne->genre) {
                $cumul = $this->cumuler([0 === $cumul[0] ? $ligne->numero : $cumul[0], $cumul[1]], $ligne->heures);
            }
        }
        $nom = $bloc[0]->nom;
        foreach ($cumul[1] as $lundi => $heures) {
            $jours = $this->jours($heures);
            if ('0.00' !== $jours && mb_strlen($nom) <= self::CLE_MAX) {
                yield new LigneImport($cumul[0], ['cle_source' => $this->cle([$nom, $lundi]), 'collaborateur' => $nom, 'semaine' => $lundi, 'jours' => $jours]);
            }
        }
    }

    /**
     * SCHEDULED est comparé, semaine par semaine, à la somme des lignes d'affectation et d'absence lues ; signalé dans le lot des affectations seulement (pas de doublon).
     *
     * @param list<LignePeople> $bloc
     *
     * @return \Generator<int, LigneImport>
     */
    private function totauxIncoherents(array $bloc): \Generator
    {
        $planifie = array_values(array_filter($bloc, static fn(LignePeople $l): bool => GenreLignePeople::Planifie === $l->genre));
        if ([] === $planifie) {
            return;
        }
        $lues = [];
        foreach ($bloc as $ligne) {
            if (\in_array($ligne->genre, [GenreLignePeople::Affectation, GenreLignePeople::Absence], true)) {
                foreach ($ligne->heures as $lundi => $heures) {
                    $lues[$lundi] = ($lues[$lundi] ?? 0.0) + $heures;
                }
            }
        }
        $annonces = $this->cumuler([$planifie[0]->numero, []], array_merge(...array_map(static fn(LignePeople $l): array => $l->heures, $planifie)))[1];
        $semaines = array_unique([...array_keys($lues), ...array_keys($annonces)]);
        sort($semaines);
        foreach ($semaines as $lundi) {
            $lu = $lues[$lundi] ?? 0.0;
            $annonce = $annonces[$lundi] ?? 0.0;
            if (abs($lu - $annonce) > self::TOLERANCE_HEURES) {
                yield $this->constat($planifie[0]->numero, TypeAnomalie::TotalIncoherent, \sprintf(
                    'Total planifié incohérent pour %s, semaine du %s : %s h annoncées par Float, %s h lues.',
                    mb_substr($bloc[0]->nom, 0, 100),
                    (new \DateTimeImmutable($lundi))->format('d/m/Y'),
                    $this->heures($annonce),
                    $this->heures($lu),
                ));
            }
        }
    }

    /**
     * @param array{0: int, 1: array<string, float>} $cumul   numéro de la première ligne et heures par lundi
     * @param array<string, float>                   $heures
     *
     * @return array{0: int, 1: array<string, float>}
     */
    private function cumuler(array $cumul, array $heures): array
    {
        foreach ($heures as $lundi => $h) {
            $cumul[1][$lundi] = ($cumul[1][$lundi] ?? 0.0) + $h;
        }
        ksort($cumul[1]);

        return $cumul;
    }

    private function jours(float $heures): string
    {
        return number_format(round($heures / self::HEURES_PAR_JOUR, 2), 2, '.', '');
    }

    private function heures(float $heures): string
    {
        return rtrim(rtrim(number_format($heures, 2, ',', ''), '0'), ',');
    }

    /** @param list<string> $parties */
    private function cle(array $parties): string
    {
        return hash('sha256', json_encode($parties, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
    }

    private function constat(int $numero, TypeAnomalie $type, string $message): LigneImport
    {
        return new LigneImport($numero, [], new ProblemeLigne($numero, $type, $message));
    }
}
