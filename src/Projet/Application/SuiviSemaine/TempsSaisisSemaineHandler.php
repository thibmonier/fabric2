<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\SuiviSemaine;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\TempsSemaineLecture;
use App\Shared\Domain\Horloge;

/**
 * « Temps saisis » de l'accueil du chef de projet : la dernière semaine complète (celle en cours n'est pas finie), temps contre jours affectés fermes.
 * Le droit de voir les projets est exigé par l'appelant.
 */
final readonly class TempsSaisisSemaineHandler
{
    public function __construct(private TempsSemaineLecture $lecture, private Horloge $horloge) {}

    /** @param list<ProjetConsomme> $projets */
    public function __invoke(array $projets): TempsSaisisSemaine
    {
        $lundi = PointHebdo::lundiDe($this->horloge->maintenant())->modify('-7 days');
        $lignes = $this->lecture->parProjet(array_map(static fn(ProjetConsomme $p): string => $p->id, $projets), $lundi);
        $saisis = 0;
        $attendus = 0;
        $plusEnRetard = null;
        $ecartMax = 0;
        foreach ($projets as $projet) {
            $ligne = $lignes[$projet->id] ?? ['saisis' => '0.00', 'attendus' => '0.00'];
            $s = Centiemes::depuis($ligne['saisis']);
            $a = Centiemes::depuis($ligne['attendus']);
            $saisis += $s;
            $attendus += $a;
            if ($a - $s > $ecartMax) {
                $ecartMax = $a - $s;
                $plusEnRetard = $projet->nom;
            }
        }

        return new TempsSaisisSemaine(
            (int) $lundi->format('W'),
            Centiemes::texte($saisis),
            0 === $attendus ? null : Centiemes::texte($attendus),
            0 === $attendus ? null : Centiemes::texte(max(0, $attendus - $saisis)),
            $plusEnRetard,
        );
    }
}
