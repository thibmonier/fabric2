<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-035 : accueils du chef de projet et du directeur (CA-1 à CA-3) : KPI agrégés depuis les indicateurs, « Mes projets », états vides sans chiffre inventé.
final class AccueilEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLAccueilDuChefDeProjetMontreSonTitreSesKpiEtSesProjets(): void
    {
        $this->troisProjets();
        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-accueil=CP] h1', 'Aucune alerte sur vos 3 projets');
        // Atterrissages 110 + 105 + 95 = 310 j pour 300 j vendus.
        self::assertStringContainsString('+3,33 %', $this->texte('[data-kpi=derive]'));
        self::assertStringContainsString('310 j à terminaison pour 300 j vendus', $this->texte('[data-kpi=derive]'));
        self::assertCount(3, $this->client->getCrawler()->filter('[data-mes-projets] tbody tr'));
        self::assertSame('+10,00 %', $this->client->getCrawler()->filter('[data-mes-projets] tbody tr')->first()->filter('[data-derive]')->text());
    }

    public function testLaDeriveAgregeeNeCompteQueLesProjetsCalculables(): void
    {
        $this->troisProjets();
        $this->projet('100', '10', null);
        $this->ouvrir('camille-cp');

        self::assertStringContainsString('+3,33 %', $this->texte('[data-kpi=derive]'));
        self::assertStringContainsString('1 projet sans dérive calculable exclu', $this->texte('[data-kpi=derive]'));
        self::assertSame('non calculable', $this->client->getCrawler()->filter('[data-mes-projets] [data-derive]')->last()->text());
    }

    public function testLaMargeAgregeeExclutLesProjetsMasquesEtLeDit(): void
    {
        (new CasMarges($this->base))->avecPersonnes(6);
        // Deux personnes seulement : le coût d'une personne se déduirait, la marge est masquée pour le CP (profil « dev » déjà valorisé).
        [, $lot] = $this->base->creerProjetValorise('camille-cp', ['dev', 'dev'], '100000', '70000', '10000');
        $this->base->ajouterResteAFaire($lot, '20');
        $this->ouvrir('camille-cp');

        $marge = $this->texte('[data-kpi=marge]');
        self::assertStringContainsString('58,00 %', $marge);
        self::assertStringContainsString('Vendue à 30,00 % · écart de +28,00 points', $marge);
        self::assertStringContainsString('1 projet à marge masquée exclu', $marge);
    }

    public function testToutesMargesMasqueesLaCarteNAucunChiffre(): void
    {
        (new CasMarges($this->base))->avecPersonnes(2);
        $this->ouvrir('camille-cp');

        $marge = $this->texte('[data-kpi=marge]');
        self::assertStringNotContainsString('%', $marge);
        self::assertStringContainsString('Non calculée', $marge);
        self::assertStringContainsString('1 projet à marge masquée exclu', $marge);
    }

    public function testSansAlerteLaSectionLeDitSansChiffre(): void
    {
        $this->troisProjets();
        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-alertes]', 'Aucune alerte');
        self::assertSelectorNotExists('[data-alertes] li');
        self::assertSelectorTextContains('[data-a-faire]', 'Remplir 3 points hebdomadaires');
        self::assertSelectorTextNotContains('[data-a-faire]', 'prochain sprint');
    }

    public function testLesKpiSansDonneesDisentLeurAbsence(): void
    {
        $this->troisProjets();
        $this->ouvrir('camille-cp');

        self::assertStringContainsString('Aucune échéance saisie', $this->texte('[data-kpi=facture]'));
        self::assertStringContainsString('Aucun jour affecté', $this->texte('[data-kpi=temps-saisis]'));
        foreach (['facture', 'temps-saisis'] as $kpi) {
            self::assertStringNotContainsString('arrivera', $this->texte('[data-kpi=' . $kpi . ']'));
        }
        foreach (['sante', 'huit-semaines', 'jalon'] as $colonne) {
            self::assertStringContainsString('Non disponible', $this->texte('[data-mes-projets] tbody tr [data-' . $colonne . ']'));
        }
    }

    public function testSansProjetLAccueilLeDitEtNeCalculeRien(): void
    {
        $this->ouvrir('camille-cp');

        self::assertSelectorTextContains('[data-accueil=CP] h1', 'Aucun projet');
        self::assertSelectorTextContains('[data-mes-projets-vide]', 'Aucun projet');
        self::assertStringContainsString('Non calculée', $this->texte('[data-kpi=derive]'));
    }

    public function testLAccueilDuDirecteurAgregeTousLesProjetsEtMontreSesEtatsVides(): void
    {
        $this->troisProjets('alex-cp');
        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-accueil=DP] h1', 'Rien ne demande votre intervention');
        // Maquette : quatre cartes sur une ligne (décisions, marge perdue, intercontrat, facturation en retard) ; dérive et marge restent à l'accueil du chef de projet.
        self::assertSelectorCount(4, '.accueil__kpis [data-kpi]');
        self::assertSelectorNotExists('[data-kpi=derive]');
        self::assertSelectorNotExists('[data-kpi=marge]');
        self::assertStringContainsString('Aucun projet critique', $this->texte('[data-kpi=marge-perdue]'));
        self::assertStringContainsString('Pas encore de données', $this->texte('[data-kpi=intercontrat]'));
        // US-018 : le tableau « Projets » cède la place aux décisions à prendre ; aucun projet critique ici, donc aucune décision.
        self::assertSelectorNotExists('[data-projets-directeur]');
        self::assertSelectorTextContains('[data-section=decisions] [data-decisions-vide]', 'Aucune décision à prendre');
        self::assertSelectorTextContains('[data-section=staffing]', 'Aucune donnée de staffing');
        // Sprint 6 : les chiffres de la BU (maquette chiffres-bu) remplacent l'ancienne carte « Finance », restée vide.
        self::assertSelectorNotExists('[data-section=finance]');
    }

    // US-039 CA-1 : montant cumulé, nombre d'échéances et ancienneté de la plus ancienne, avec un lien vers son échéancier.
    public function testLaCarteFacturationEnRetardMontreLeMontantEtLaPlusAncienne(): void
    {
        $projet = $this->base->creerProjet('alex-cp', '100000', '100', '70000');
        $this->enAlerte($projet, 'Revue trimestrielle', '-8 days', '14400');
        $this->enAlerte($projet, 'Solde', '-6 days', '3600.50');
        $this->ouvrir('dominique-dp');

        $carte = $this->texte('[data-kpi=facturation-retard]');
        self::assertStringContainsString('18 000,50 €', $carte);
        self::assertStringContainsString('2 échéances · 8 jours de retard', $carte);
        self::assertStringContainsString('la plus ancienne', $carte);
        self::assertSame('/projets/' . $projet . '#titre-echeancier', $this->client->getCrawler()->filter('[data-kpi=facturation-retard] a')->attr('href'));
    }

    // US-039 CA-2 : rien en retard, et plus de promesse « arrivera dans un prochain sprint ».
    public function testSansEcheanceEnRetardLaCarteLeDit(): void
    {
        $this->ouvrir('dominique-dp');

        $carte = $this->texte('[data-kpi=facturation-retard]');
        self::assertStringContainsString('Aucune facturation en retard', $carte);
        self::assertStringNotContainsString('prochain sprint', $carte);
    }

    // US-039 CA-3 : une échéance facturée n'est plus comptée.
    public function testUneEcheanceFactureeNEstPlusCompteeDansLaCarte(): void
    {
        $projet = $this->base->creerProjet('alex-cp', '100000', '100', '70000');
        $id = $this->enAlerte($projet, 'Revue trimestrielle', '-8 days', '14400');
        $this->base->marquerFacturee($id);
        $this->ouvrir('dominique-dp');

        self::assertStringContainsString('Aucune facturation en retard', $this->texte('[data-kpi=facturation-retard]'));
    }

    // US-039 CA-4 : la carte n'existe pas sur l'accueil du chef de projet.
    public function testLeChefDeProjetNAPasLaCarteFacturationEnRetard(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '100', '70000');
        $this->enAlerte($projet, 'Revue trimestrielle', '-8 days', '14400');
        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-kpi=facturation-retard]');
    }

    private function enAlerte(string $projet, string $libelle, string $decalage, string $montant): string
    {
        $id = $this->base->ajouterEcheance($projet, $libelle, (HorlogeFigee::relatif('today'))->modify($decalage)->format('Y-m-d'), $montant);
        $this->base->ouvrirAlerteEcheance($projet, $id);

        return $id;
    }

    public function testLeChefDeProjetNAPasLaMargePerdue(): void
    {
        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-kpi=marge-perdue]');
    }

    /** Dérives +10 % (110/100), +5 % (105/100), −5 % (95/100). */
    private function troisProjets(string $chef = 'camille-cp'): void
    {
        $this->projet('100', '60', '50', $chef);
        $this->projet('100', '50', '55', $chef);
        $this->projet('100', '40', '55', $chef);
    }

    private function projet(string $vendu, string $consomme, ?string $resteAFaire, string $chef = 'camille-cp'): void
    {
        $projet = $this->base->creerProjet($chef, '100000', $vendu, '70000');
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', $consomme);
        if (null !== $resteAFaire) {
            $this->base->ajouterResteAFaire($lot, $resteAFaire);
        }
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }

    private function texte(string $selecteur): string
    {
        return (string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter($selecteur)->first()->text());
    }
}
