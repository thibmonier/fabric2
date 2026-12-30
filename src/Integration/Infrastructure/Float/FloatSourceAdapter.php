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

    public function __construct(private AffectationsFloat $float, private LoggerInterface $journal = new NullLogger()) {}

    public function verifier(string $emplacement, TypeObjet $type): void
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
     * Les pages sont lues au fil de l'eau, dans la transaction de l'import : un échec de Float l'annule et rejette l'import
     * (FichierInvalide, comme un fichier illisible) au lieu de le laisser « en cours » et de bloquer le suivant.
     *
     * @return \Generator<int, LigneImport>
     */
    private function lignes(string $source): \Generator
    {
        try {
            yield from $this->lignesDeFloat();
        } catch (JetonFloatRefuse|FloatIndisponible $erreur) {
            $this->journal->error('Import Float échoué : {raison}', ['raison' => $erreur->getMessage()]);

            throw FichierInvalide::sourceInaccessible($source);
        }
    }

    /** @return \Generator<int, LigneImport> */
    private function lignesDeFloat(): \Generator
    {
        $numero = 1;
        foreach ($this->float->allocations() as $allocation) {
            foreach ($this->semaines($allocation) as $lundi => $jours) {
                yield new LigneImport(++$numero, [
                    'cle_source' => \sprintf('%s-%s', $allocation->id, $lundi),
                    'collaborateur' => $allocation->personneId,
                    'projet' => $allocation->projetId,
                    'semaine' => $lundi,
                    'jours' => number_format($jours, 2, '.', ''),
                    'nature' => $allocation->ferme ? 'ferme' : 'provisoire',
                ]);
            }
        }
    }

    /** @return array<string, float> lundi (AAAA-MM-JJ) => jours ouvrés alloués cette semaine-là */
    private function semaines(AllocationFloat $allocation): array
    {
        $jour = $this->date($allocation->debut);
        $fin = $this->date($allocation->fin);
        $semaines = [];
        for (; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            if ((int) $jour->format('N') < 6) {
                $lundi = $jour->modify('monday this week')->format('Y-m-d');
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
