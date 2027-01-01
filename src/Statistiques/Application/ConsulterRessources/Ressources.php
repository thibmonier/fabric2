<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Application\ActiviteQuatreSemaines\ActiviteQuatreSemaines;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\SeuilsOccupation;

/** Tout l'écran « Staffing et ressources » : tuiles, charge contre capacité, personnes à traiter, profils. Calculé à chaque appel, rien n'est enregistré. */
final readonly class Ressources
{
    /**
     * @param list<string>              $profils   tous les profils proposés au filtre
     * @param list<SemaineRessources>   $semaines  toutes les semaines de l'horizon
     * @param list<PersonneATraiter>    $personnes sur les six premières semaines
     * @param list<LigneProfil>         $parProfil sur les quatre premières semaines
     * @param list<\DateTimeImmutable>  $semainesPersonnes
     * @param list<ActionBesoin>        $actions
     * @param list<ClientFinance>       $clients   options du filtre client
     */
    public function __construct(
        public HorizonRessources $horizon,
        public ?string $profil,
        public array $profils,
        public bool $staffingConnu,
        public array $semaines,
        public ActiviteQuatreSemaines $activite,
        public ?ChiffreBu $tace,
        public BesoinsNonCouverts $besoins,
        public SeuilsOccupation $seuils,
        public array $semainesPersonnes,
        public array $personnes,
        public array $parProfil,
        public array $actions,
        public ProvisoiresAConfirmer $provisoires,
        public ?FiltreAffectations $filtre = null,
        public array $clients = [],
        public int $nombrePersonnes = 0,
    ) {}
}
