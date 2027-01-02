<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\FloatIndisponible;
use App\Integration\Domain\JetonFloatRefuse;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Allocations Float → lignes « affectations » du format commun, une par semaine (lundi) : mêmes colonnes que le CSV.
 * `emplacement` est symbolique (rien n'est déposé). Les personnes et projets inconnus deviennent des anomalies par le validateur existant.
 */
final readonly class FloatSourceAdapter implements SourceAdapter
{
    // shortcut: journée de 8 h fixe pour convertir les heures Float en jours, à rendre configurable si la finance l'exige.
    private const float HEURES_PAR_JOUR = 8.0;
    /** Fenêtre raisonnable d'une allocation : durée maximale, et distance maximale à aujourd'hui. */
    private const string DUREE_MAX = '2 years';
    private const int LIGNES_MAX = 200_000;

    public function __construct(private AffectationsFloat $float, private Horloge $horloge, private LoggerInterface $journal = new NullLogger()) {}

    public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void
    {
        if (TypeObjet::Affectations !== $type) {
            throw FichierInvalide::typeInconnu($type->value);
        }
    }

    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
    {
        $this->verifier($emplacement, $type);

        return new LotImport($source, $type, $this->lignes($source));
    }

    /**
     * Toutes les pages sont lues ICI, avant que l'import n'ouvre sa transaction : aucune connexion ni verrou n'est tenu pendant les appels HTTP.
     * Un échec de Float rejette l'import (FichierInvalide, comme un fichier illisible) au lieu de le laisser « en cours » et de bloquer le suivant.
     *
     * @return list<LigneImport>
     */
    private function lignes(string $source): array
    {
        try {
            return $this->lignesDeFloat();
        } catch (JetonFloatRefuse|FloatIndisponible $erreur) {
            $this->journal->error('Import Float échoué : {raison}', ['raison' => $erreur->getMessage()]);

            throw FichierInvalide::sourceInaccessible($source);
        }
    }

    /** @return list<LigneImport> */
    private function lignesDeFloat(): array
    {
        $lignes = [];
        foreach ($this->float->allocations() as $allocation) {
            foreach ($this->lignesDe($allocation) as $ligne) {
                // Tampon borné : l'import s'applique en une transaction et en mémoire.
                if (\count($lignes) >= self::LIGNES_MAX) {
                    throw FichierInvalide::sourceTropVolumineuse();
                }
                $lignes[] = new LigneImport(\count($lignes) + 2, $ligne);
            }
        }

        return $lignes;
    }

    /** @return \Generator<int, array<string, string>> */
    private function lignesDe(AllocationFloat $allocation): \Generator
    {
        $debut = $this->date($allocation->debut);
        if ($this->horsFenetre($debut, $this->date($allocation->fin))) {
            // Une anomalie plutôt qu'une boucle sur des années : « jours » illisible, donc ligne refusée par le validateur.
            yield $this->ligne($allocation, $this->lundi($debut), 'hors fenêtre de ±2 ans, ou fin avant début : ' . $allocation->debut . ' → ' . $allocation->fin);

            return;
        }

        foreach ($this->semaines($allocation) as $lundi => $jours) {
            yield $this->ligne($allocation, $lundi, number_format($jours, 2, '.', ''));
        }
    }

    /** @return array<string, string> */
    private function ligne(AllocationFloat $allocation, string $lundi, string $jours): array
    {
        return [
            'cle_source' => \sprintf('%s-%s', $allocation->id, $lundi),
            'collaborateur' => $allocation->personneId,
            'projet' => $allocation->projetId,
            'semaine' => $lundi,
            'jours' => $jours,
            'nature' => $allocation->ferme ? 'ferme' : 'provisoire',
        ];
    }

    private function lundi(\DateTimeImmutable $jour): string
    {
        return $jour->modify('monday this week')->format('Y-m-d');
    }

    private function horsFenetre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): bool
    {
        $maintenant = $this->horloge->maintenant();

        return $fin < $debut
            || $fin > $debut->modify(self::DUREE_MAX)
            || $debut < $maintenant->modify('-' . self::DUREE_MAX)
            || $debut > $maintenant->modify('+' . self::DUREE_MAX);
    }

    /** @return array<string, float> lundi (AAAA-MM-JJ) => jours ouvrés alloués cette semaine-là */
    private function semaines(AllocationFloat $allocation): array
    {
        $jour = $this->date($allocation->debut);
        $fin = $this->date($allocation->fin);
        $semaines = [];
        for (; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            if ((int) $jour->format('N') < 6) {
                $lundi = $this->lundi($jour);
                $semaines[$lundi] = ($semaines[$lundi] ?? 0.0) + $allocation->heuresParJour / self::HEURES_PAR_JOUR;
            }
        }

        return $semaines;
    }

    private function date(string $texte): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $texte);

        return false !== $date && $date->format('Y-m-d') === $texte ? $date : throw FichierInvalide::illisible();
    }
}
