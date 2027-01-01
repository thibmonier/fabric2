<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Application\Accueil;

use App\Projet\Domain\EcheanceAVenir;
use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\ProchainesEcheancesRepository;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\TypeEcheance;
use App\Shared\Domain\Horloge;

/**
 * Les cinq prochaines échéances des 30 jours sur les projets déjà lus du périmètre (le droit de les voir est exigé par l'appelant) : jalons et facturations
 * (une requête), actions des notes à échéance et point hebdomadaire de la semaine (chef de projet seulement, le directeur suit jalons et facturations du portefeuille).
 * Le point hebdomadaire manquant est daté du jeudi de la semaine (jour où l'alerte se déclenche, ADR-008), ou d'aujourd'hui si le jeudi est passé.
 */
final readonly class ProchainesEcheancesHandler
{
    public const int LIMITE = 5;
    public const int JOURS = 30;
    private const int JOUR_DU_POINT = 3;

    public function __construct(private ProchainesEcheancesRepository $echeances, private NoteRepository $notes, private PointHebdoRepository $points, private Horloge $horloge) {}

    /** @param list<ProjetConsomme> $projets */
    public function __invoke(array $projets, bool $directeur = false): ProchainesEcheances
    {
        if ([] === $projets) {
            return new ProchainesEcheances([]);
        }
        $maintenant = $this->horloge->maintenant();
        $aujourdhui = new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $avant = $aujourdhui->modify(\sprintf('+%d days', self::JOURS + 1));
        $ids = array_map(static fn(ProjetConsomme $p): string => $p->id, $projets);
        $echeances = $this->echeances->jalonsEtFacturations($ids, $aujourdhui, $avant, self::LIMITE);
        if (!$directeur) {
            $noms = array_column(array_map(static fn(ProjetConsomme $p): array => [$p->id, $p->nom], $projets), 1, 0);
            $echeances = [...$echeances, ...$this->actions($ids, $noms, $aujourdhui, $avant), ...$this->pointsManquants($ids, $noms, $aujourdhui, $maintenant)];
        }
        usort($echeances, static fn(EcheanceAVenir $a, EcheanceAVenir $b): int => [$a->date, $a->type->rang(), $a->projetNom, $a->libelle] <=> [$b->date, $b->type->rang(), $b->projetNom, $b->libelle]);

        return new ProchainesEcheances(\array_slice($echeances, 0, self::LIMITE));
    }

    /**
     * @param list<string>          $ids
     * @param array<string, string> $noms
     *
     * @return list<EcheanceAVenir>
     */
    private function actions(array $ids, array $noms, \DateTimeImmutable $depuis, \DateTimeImmutable $avant): array
    {
        return array_values(array_filter(array_map(
            static fn(Note $n): ?EcheanceAVenir => null === $n->echeance ? null : new EcheanceAVenir(TypeEcheance::Action, $n->echeance, $n->projetId, $noms[$n->projetId] ?? '', $n->contenu),
            $this->notes->actionsEchues($ids, $depuis, $avant),
        )));
    }

    /**
     * @param list<string>          $ids
     * @param array<string, string> $noms
     *
     * @return list<EcheanceAVenir>
     */
    private function pointsManquants(array $ids, array $noms, \DateTimeImmutable $aujourdhui, \DateTimeImmutable $maintenant): array
    {
        $lundi = PointHebdo::lundiDe($maintenant);
        $jeudi = $lundi->modify(\sprintf('+%d days', self::JOUR_DU_POINT));
        $date = max($aujourdhui, $jeudi);
        $avecPoint = array_flip($this->points->projetsAvecPoint($ids, $lundi));

        return array_values(array_map(
            static fn(string $id): EcheanceAVenir => new EcheanceAVenir(TypeEcheance::PointHebdo, $date, $id, $noms[$id] ?? '', 'Point hebdomadaire de la semaine'),
            array_filter($ids, static fn(string $id): bool => !isset($avecPoint[$id])),
        ));
    }
}
