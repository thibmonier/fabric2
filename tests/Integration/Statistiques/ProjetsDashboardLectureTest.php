<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\ProjetsDashboardLecture;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Infrastructure\Doctrine\DbalProjetsDashboardLecture;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-057 : lecture DBAL du dashboard Projets (CA-1 santé, CA-4 liste, CA-7 aucun projet). « Aujourd'hui » = lundi 28/12/2026.
final class ProjetsDashboardLectureTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private string $critique;
    private string $sain;
    private string $termine;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->base->definirCoutProfil('dev', '300');
        // Critique : forfait de Camille, 100 j vendus, 50 consommés, 62,5 de reste, coût consommé 50 × 300 = 15 000 €.
        $this->critique = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000');
        $lot = $this->base->creerLot($this->critique, '100');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->critique, $lot, '2026-12-07', '50');
        $this->fait($this->critique, '2026-12-20', '50', '62.5', 'rouge');
        // Sain : régie d'un autre client et d'un autre chef, budget révisé à 80 j pour 100 j de lots, aucun reste à faire saisi.
        $autreClient = $this->base->creerClient('Banque du Littoral');
        $this->sain = $this->base->creerProjet(chefProjetCode: 'alex-cp', budgetJoursRevise: '80', clientId: $autreClient, type: 'regie');
        $this->base->creerLot($this->sain, '100');
        $this->fait($this->sain, '2026-12-20', '10', null, 'vert');
        $this->base->creerJalon($this->sain, '2027-01-12', 'Recette');
        $this->base->creerJalon($this->sain, '2026-12-01', 'Passé');
        // Terminé : sa fin prévue est passée, il n'est pas actif.
        $this->termine = $this->base->creerProjet();
        $this->connexion()->update('projet', ['fin_prevue' => '2026-11-30'], ['id' => $this->termine]);
    }

    public function testCA1OnNeLitQueLesProjetsActifsAvecLeurSanteLueSurLeDernierFait(): void
    {
        $this->fait($this->critique, '2026-12-10', '40', '80', 'vert');

        $projets = $this->lire()->projets;

        self::assertSame([$this->critique, $this->sain], array_map(static fn($p): string => $p->id, $projets));
        self::assertSame([SanteProjet::Critique, SanteProjet::SousControle], array_map(static fn($p): ?SanteProjet => $p->sante, $projets));
    }

    // US-059 : la santé est celle que lit l'accueil (le dernier calcul de santé), même si un fait plus récent n'en porte pas.
    public function testUnFaitPlusRecentSansSanteLaisseLaDerniereSanteCalculee(): void
    {
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $this->critique, 'jour' => '2026-12-22', 'consomme_jours' => '52', 'raf_jours' => '60', 'statut_calcule' => 'complet', 'sante_calculee' => null]);

        $projets = $this->lire(FiltresProjets::depuis('critique', null, null, null))->projets;

        self::assertSame([$this->critique], array_map(static fn($p): string => $p->id, $projets));
        self::assertSame(SanteProjet::Critique, $projets[0]->sante);
    }

    public function testUnProjetSansFaitNEstPasEvalueEtNEstJamaisVertParDefaut(): void
    {
        $this->connexion()->executeStatement('DELETE FROM fait_quotidien_projet WHERE projet_id = ?', [$this->sain]);

        self::assertNull($this->lire()->projets[1]->sante);
    }

    public function testCA4LeVenduLeConsommeLeResteEtLesCoutsVientDesFaitsEtDesTemps(): void
    {
        [$critique, $sain] = $this->lire()->projets;

        self::assertSame(['100.00', '50.00', '62.50', '112.50', '12.50'], [$critique->vendu()->enTexte(), $critique->chiffres->consomme->enTexte(), $critique->chiffres->resteAFaire?->enTexte(), $critique->atterrissage()?->enTexte(), $critique->derive()]);
        self::assertSame('15000.00', $critique->chiffres->coutConsomme?->enTexte());
        // Budget révisé (80 j) avant les lots (100 j) ; sans reste à faire saisi, ni atterrissage ni dérive.
        self::assertSame('80.00', $sain->vendu()->enTexte());
        self::assertNull($sain->atterrissage());
        self::assertNull($sain->derive());
    }

    public function testCA4LeChefLeClientLeTypeEtLeProchainJalonSontLus(): void
    {
        [$critique, $sain] = $this->lire()->projets;

        self::assertSame(['camille-cp', 'forfait'], [$critique->chefProjet, $critique->type]);
        self::assertSame(['alex-cp', 'regie', 'Banque du Littoral'], [$sain->chefProjet, $sain->type, $sain->client]);
        self::assertNull($critique->prochainJalon);
        self::assertSame('2027-01-12', $sain->prochainJalon?->format('Y-m-d'));
    }

    public function testLesFiltresSanteTypeClientEtChefRestreignentLaListe(): void
    {
        $lire = fn(FiltresProjets $f): array => array_map(static fn($p): string => $p->id, $this->lire($f)->projets);

        self::assertSame([$this->critique], $lire(FiltresProjets::depuis('critique', null, null, null)));
        self::assertSame([$this->sain], $lire(FiltresProjets::depuis(null, 'regie', null, null)));
        self::assertSame([$this->sain], $lire(FiltresProjets::depuis(null, null, null, 'alex-cp')));
        $littoral = $this->connexion()->fetchOne('SELECT id FROM client WHERE nom = ?', ['Banque du Littoral']);
        \assert(\is_string($littoral));
        self::assertSame([$this->sain], $lire(FiltresProjets::depuis(null, null, $littoral, null)));
        self::assertSame([], $lire(FiltresProjets::depuis('a_surveiller', null, null, null)));
    }

    public function testLesPersonnesDerriereLesCoutsServentAuMasquage(): void
    {
        self::assertSame(1, $this->lire()->personnes);
        self::assertSame(0, $this->lire(FiltresProjets::depuis(null, 'regie', null, null))->personnes);
    }

    public function testCA7AucunProjetActifDonneUneListeVideEtAucunePersonne(): void
    {
        $this->connexion()->executeStatement("UPDATE projet SET fin_prevue = '2026-01-01'");

        $donnees = $this->lire();

        self::assertSame([], $donnees->projets);
        self::assertSame(0, $donnees->personnes);
    }

    public function testLesListesDesFiltresSontLesClientsEtLesChefsDeProjet(): void
    {
        $lecture = $this->lecture();

        self::assertSame(['alex-cp', 'camille-cp'], $lecture->chefsDeProjet());
        self::assertContains('Banque du Littoral', array_map(static fn($c): string => $c->nom, $lecture->clients()));
    }

    public function testLaLectureTientEnCinqRequetesAuPlus(): void
    {
        $compteur = self::getContainer()->get(CompteurRequetes::class);
        \assert($compteur instanceof CompteurRequetes);
        $lecture = $this->lecture();
        $compteur->remettreAZero();

        $lecture->lire(FiltresProjets::depuis(null, null, null, null), new \DateTimeImmutable('2026-12-28'));

        self::assertLessThanOrEqual(5, $compteur->nombre());
    }

    private function fait(string $projet, string $jour, string $consomme, ?string $reste, string $sante): void
    {
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => $jour, 'consomme_jours' => $consomme, 'raf_jours' => $reste, 'statut_calcule' => 'complet', 'sante_calculee' => $sante]);
    }

    private function lire(?FiltresProjets $filtres = null): \App\Statistiques\Domain\DonneesProjets
    {
        return $this->lecture()->lire($filtres ?? FiltresProjets::depuis(null, null, null, null), new \DateTimeImmutable('2026-12-28'));
    }

    private function lecture(): ProjetsDashboardLecture
    {
        return new DbalProjetsDashboardLecture($this->connexion());
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
