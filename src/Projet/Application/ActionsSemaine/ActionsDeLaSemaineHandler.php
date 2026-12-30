<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\ActionsSemaine;

use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\ProjetConsomme;
use App\Shared\Domain\Horloge;

/**
 * Ce qu'un chef de projet a à faire cette semaine sur les projets déjà lus de son périmètre (le droit de les voir est exigé par l'appelant) :
 * le point hebdomadaire de la semaine en cours qui manque, et les actions des notes dont l'échéance est passée.
 *
 * shortcut: aucune action ne peut être close (le fil est en ajout seul) ; seules les actions échues depuis moins de 14 jours remontent,
 * pour que l'accueil ne se remplisse pas d'actions anciennes, à lever quand une action pourra être clôturée.
 */
final readonly class ActionsDeLaSemaineHandler
{
    public const int JOURS_ECHUS_MAX = 14;

    public function __construct(private NoteRepository $notes, private PointHebdoRepository $points, private Horloge $horloge) {}

    /** @param list<ProjetConsomme> $projets */
    public function __invoke(array $projets): ActionsDeLaSemaine
    {
        if ([] === $projets) {
            return new ActionsDeLaSemaine([], []);
        }
        $ids = array_map(static fn(ProjetConsomme $p): string => $p->id, $projets);
        $maintenant = $this->horloge->maintenant();
        $avecPoint = array_flip($this->points->projetsAvecPoint($ids, PointHebdo::lundiDe($maintenant)));
        $parId = array_column(array_map(static fn(ProjetConsomme $p): array => [$p->id, $p], $projets), 1, 0);
        $aujourdhui = new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));

        return new ActionsDeLaSemaine(
            array_values(array_filter($projets, static fn(ProjetConsomme $p): bool => !isset($avecPoint[$p->id]))),
            array_map(
                static fn($note): ActionEchue => new ActionEchue($note, $note->projetId, $parId[$note->projetId]->nom),
                $this->notes->actionsEchues($ids, $aujourdhui->modify('-' . self::JOURS_ECHUS_MAX . ' days'), $aujourdhui),
            ),
        );
    }
}
