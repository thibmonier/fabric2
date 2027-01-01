<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ConsulterRessources\ConsulterRessourcesHandler;
use App\Statistiques\Application\ConsulterRessources\HorizonRessources;
use App\Statistiques\Application\ConsulterRessources\Ressources;
use App\Statistiques\Domain\StatutOccupation;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ActiviteEnMemoire;
use App\Tests\Support\Statistiques\BesoinsEnMemoire;
use App\Tests\Support\Statistiques\ChiffresBuEnMemoire;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\IndicateursStandard;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\RessourcesEnMemoire;
use App\Tests\Support\Statistiques\SeuilsIntercontratEnMemoire;
use App\Tests\Support\Statistiques\SeuilsOccupationEnMemoire;
use PHPUnit\Framework\TestCase;

// US-046 : écran « Staffing et ressources ». L'horloge fixe est le lundi 28/12/2026 : l'horizon commence le lundi 04/01/2027 (S1).
final class ConsulterRessourcesHandlerTest extends TestCase
{
    private RessourcesEnMemoire $ressources;
    private BesoinsEnMemoire $besoins;
    private ActiviteEnMemoire $activite;

    protected function setUp(): void
    {
        $this->ressources = new RessourcesEnMemoire();
        $this->besoins = new BesoinsEnMemoire();
        $this->activite = new ActiviteEnMemoire();
    }

    public function testCA1LHorizonParDefautCompteDouzeSemainesDepuisLeLundiSuivant(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');

        $ressources = $this->consulter();

        self::assertSame(HorizonRessources::DouzeSemaines, $ressources->horizon);
        self::assertCount(12, $ressources->semaines);
        self::assertSame('2027-01-04', $ressources->semaines[0]->debut->format('Y-m-d'));
        self::assertSame('2027-03-22', $ressources->semaines[11]->debut->format('Y-m-d'));
        self::assertSame([1, 2], [$ressources->semaines[0]->numero, $ressources->semaines[1]->numero]);
    }

    public function testCA1LaChargeEtLaCapaciteSontSommeesParSemaineCongesDeduits(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');
        $this->personne('Paul', 'qa', '2027-01-04', provisoire: '2.5');
        $this->personne('Léa', 'dev_front', '2027-01-04', conges: '2');

        $semaine = $this->consulter()->semaines[0];

        self::assertSame(['13.00', '5.00', '2.50'], [$semaine->capacite->enTexte(), $semaine->ferme->enTexte(), $semaine->provisoire->enTexte()]);
        self::assertSame('5.50', $semaine->ecart()->enTexte(), 'Capacité de 13 j moins 7,5 j de charge.');
        self::assertSame(1, $semaine->ecartEnPersonnes(), '5,5 j ÷ 5 j par personne, arrondi à l\'entier.');
    }

    public function testCA2LesPersonnesATraiterSontLibresSousChargeesOuAuDessusDeCentPourCent(): void
    {
        foreach (['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25', '2027-02-01', '2027-02-08', '2027-02-15'] as $rang => $lundi) {
            $this->personne('Libre', 'dev_back', $lundi, ferme: 1 === $rang ? '5' : '0');
            $this->personne('Sous', 'qa', $lundi, ferme: '3');
            $this->personne('Sur', 'devops', $lundi, ferme: '6.25');
            $this->personne('Normale', 'qa', $lundi, ferme: '5');
            $this->personne('Conges', 'qa', $lundi, conges: '5');
        }

        $personnes = $this->consulter()->personnes;

        self::assertSame(['Libre', 'Sous', 'Sur'], array_map(static fn($p): string => $p->nom, $personnes), 'Libres d\'abord, puis sous-chargées, puis au-dessus de 100 %.');
        self::assertSame([StatutOccupation::Libre, StatutOccupation::Normal], array_map(static fn($c): StatutOccupation => $c->statut, \array_slice($personnes[0]->cellules, 0, 2)));
        self::assertSame('125.00', $personnes[2]->cellules[0]->taux?->enTexte());
        self::assertCount(6, $personnes[0]->cellules, 'Six semaines affichées sur sept lues.');
    }

    public function testCA3LeFiltreDeProfilRestreintTout(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');
        $this->personne('Paul', 'qa', '2027-01-04');

        $ressources = $this->consulter(profil: 'qa');

        self::assertSame('qa', $ressources->profil);
        self::assertSame(['dev_back', 'qa'], $ressources->profils, 'Le filtre propose toujours tous les profils.');
        self::assertSame('5.00', $ressources->semaines[0]->capacite->enTexte());
        self::assertSame(['Paul'], array_map(static fn($p): string => $p->nom, $ressources->personnes));
        self::assertSame(['qa'], array_map(static fn($l): string => $l->profil, $ressources->parProfil));
    }

    public function testCA3UnProfilOuUnHorizonInconnusSontRefuses(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04');

        $this->expectException(\InvalidArgumentException::class);

        $this->consulter(profil: 'inconnu');
    }

    public function testUnHorizonHorsListeEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->consulter(horizon: '7s');
    }

    public function testLesQuatreHorizonsDeLaMaquette(): void
    {
        foreach (['12s' => 12, '4s' => 4, '6m' => 26, '12m' => 52] as $code => $semaines) {
            $this->personne('Julie', 'dev_back', '2027-01-04');

            self::assertCount($semaines, $this->consulter(horizon: $code)->semaines, $code);
        }
    }

    public function testCA5SansAucuneAffectationLeStaffingEstInconnu(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04');

        $ressources = $this->consulter();

        self::assertFalse($ressources->staffingConnu);
        self::assertNull($ressources->activite->moyenne(), 'Jamais un 100 % inventé.');
    }

    public function testLeStaffingResteConnuQuandLeProfilFiltreNAAucuneAffectation(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');
        $this->personne('Paul', 'qa', '2027-01-04');

        $ressources = $this->consulter(profil: 'qa');

        self::assertTrue($ressources->staffingConnu, 'L\'import existe : le QA est simplement libre, ce n\'est pas une donnée absente.');
        self::assertSame('0.00', $ressources->semaines[0]->ferme->enTexte());
    }

    public function testLesJoursLibresEtLesBesoinsParProfilSurQuatreSemaines(): void
    {
        foreach (['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'] as $lundi) {
            $this->personne('Julie', 'dev_back', $lundi, ferme: '4');
            $this->personne('Paul', 'dev_back', $lundi, ferme: '5');
            $this->personne('Ana', 'devops', $lundi, ferme: '5');
        }
        $this->personne('Julie', 'dev_back', '2027-02-01');
        $this->besoins->ligne('p-1', 'dev_back', '2027-01-04', '3')->ligne('p-1', 'dev_back', '2027-01-11', '3', ferme: '1')->ligne('p-1', 'devops', '2027-01-04', '2')->ligne('p-1', 'devops', '2027-02-01', '5');

        $profils = $this->consulter()->parProfil;

        self::assertSame(['dev_back', 'devops'], array_map(static fn($l): string => $l->profil, $profils));
        self::assertSame([2, '4.00', '5.00', '-1.00'], [$profils[0]->effectif, $profils[0]->joursLibres->enTexte(), $profils[0]->besoin->enTexte(), $profils[0]->ecart()->enTexte()], 'Dev back : 4 j libres, besoin non couvert de 3 + 2 j.');
        self::assertSame(['0.00', '2.00'], [$profils[1]->joursLibres->enTexte(), $profils[1]->besoin->enTexte()], 'Le besoin du 01/02 est hors des quatre semaines.');
    }

    public function testLeBesoinNonCouvertDeLaTuileCompteLesJoursEtLesProjets(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');
        $this->besoins->ligne('p-1', 'dev_back', '2027-01-04', '4', ferme: '1')->ligne('p-2', 'qa', '2027-01-11', '2')->ligne('p-3', 'qa', '2027-01-11', '2', ferme: '2');

        $besoins = $this->consulter()->besoins;

        self::assertTrue($besoins->declare);
        self::assertSame('5.00', $besoins->jours->enTexte());
        self::assertSame(2, $besoins->projets, 'Le projet p-3, entièrement couvert, ne compte pas.');
    }

    public function testSansBesoinDeclareLaTuileLeDitEtNaPasDeZero(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');

        $besoins = $this->consulter()->besoins;

        self::assertFalse($besoins->declare);
    }

    public function testDesBesoinsToutsCouvertsDonnentZeroJour(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');
        $this->besoins->ligne('p-1', 'dev_back', '2027-01-04', '2', ferme: '2');

        $besoins = $this->consulter()->besoins;

        self::assertTrue($besoins->declare);
        self::assertSame(['0.00', 0], [$besoins->jours->enTexte(), $besoins->projets]);
    }

    public function testLesActionsAttenduesNommentLeProjetLeProfilEtLesPersonnesLibres(): void
    {
        foreach (['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'] as $rang => $lundi) {
            $this->personne('Tom', 'dev_back', $lundi, ferme: $rang < 3 ? '0' : '5');
            $this->personne('Julie', 'dev_back', $lundi, ferme: '5');
            $this->personne('Ana', 'devops', $lundi, ferme: '5');
        }
        $this->besoins->ligne('portail', 'dev_back', '2027-01-04', '3')->ligne('portail', 'dev_back', '2027-01-11', '3')->ligne('api', 'devops', '2027-01-18', '4');

        $actions = $this->consulter()->actions;

        self::assertSame(['Projet portail', 'Projet api'], array_map(static fn($a): string => $a->projet, $actions), 'Les plus gros besoins d\'abord.');
        self::assertSame(['dev_back', '6.00'], [$actions[0]->profil, $actions[0]->jours->enTexte()]);
        self::assertSame([['Tom', 1, 3]], array_map(static fn($l): array => [$l->nom, $l->premiereSemaine, $l->derniereSemaine], $actions[0]->libres));
        self::assertSame([], $actions[1]->libres, 'Aucun DevOps libre.');
    }

    // US-051 CA-2 : « À traiter » et le tableau des profils parlent de la même fenêtre (S1 à S4) et ne se contredisent pas.
    public function testUneActionGardeLesJoursLibresDuProfilQuandPersonneNEstEntierementLibre(): void
    {
        foreach (['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'] as $lundi) {
            $this->personne('Sam', 'dev_back', $lundi, ferme: '2.5');
        }
        $this->besoins->ligne('portail', 'dev_back', '2027-01-04', '3');

        $ressources = $this->consulter();

        self::assertSame([], $ressources->actions[0]->libres, 'Personne n\'est entièrement libre.');
        self::assertSame('10.00', $ressources->actions[0]->joursLibresProfil->enTexte(), 'Les 10 j libres du tableau des profils restent dits.');
        self::assertSame('10.00', $ressources->parProfil[0]->joursLibres->enTexte());
    }

    public function testLesPersonnesLibresDUneActionSontCellesDeLaFenetreDuBesoinSeulement(): void
    {
        foreach (['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'] as $lundi) {
            $this->personne('Tom', 'dev_back', $lundi, ferme: '5');
        }
        foreach (['2027-02-01', '2027-02-08'] as $lundi) {
            $this->personne('Tom', 'dev_back', $lundi, ferme: '0');
        }
        $this->besoins->ligne('portail', 'dev_back', '2027-01-04', '3');

        $actions = $this->consulter()->actions;

        self::assertSame([], $actions[0]->libres, 'Tom est libre en S5 et S6, hors de la fenêtre S1 à S4 du besoin.');
    }

    public function testLesAffectationsProvisoiresSontAConfirmer(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '3');
        $this->personne('Julie', 'dev_back', '2027-01-11', provisoire: '2');
        $this->personne('Paul', 'qa', '2027-01-18', provisoire: '5');
        $this->personne('Paul', 'qa', '2027-02-08', provisoire: '5');

        $provisoires = $this->consulter()->provisoires;

        self::assertSame(2, $provisoires->nombre, 'Quatre premières semaines : le provisoire du 08/02 est hors fenêtre.');
        self::assertSame('2027-01-11', $provisoires->depuis?->format('Y-m-d'));
    }

    public function testSansBesoinNiProvisoireAucuneActionAttendue(): void
    {
        $this->personne('Julie', 'dev_back', '2027-01-04', ferme: '5');

        $ressources = $this->consulter();

        self::assertSame([], $ressources->actions);
        self::assertSame(0, $ressources->provisoires->nombre);
        self::assertNull($ressources->provisoires->depuis);
    }

    private function personne(string $nom, string $profil, string $lundi, string $ferme = '0', string $provisoire = '0', string $conges = '0'): void
    {
        $this->ressources->personne($nom, $profil, $lundi, $ferme, $provisoire, $conges);
        $this->activite->personne($lundi, $ferme, $provisoire, $conges, profil: $profil);
    }

    private function consulter(?string $horizon = null, ?string $profil = null): Ressources
    {
        $horloge = new HorlogeFixe();
        $activite = new ConsulterActiviteHandler($this->activite, new SeuilsIntercontratEnMemoire(), $horloge);
        $chiffres = new ChiffresBuHandler(new ChiffresBuEnMemoire(), CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire(Role::Directeur), $horloge, IndicateursStandard::registre());

        return (new ConsulterRessourcesHandler($this->ressources, $this->besoins, new SeuilsOccupationEnMemoire(), $activite, $chiffres, $horloge))($horizon, $profil);
    }
}
