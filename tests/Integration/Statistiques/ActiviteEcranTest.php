<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-019 : carte « Staffing et ressources » et KPI « Intercontrat » de l'accueil du directeur (CA-1 à CA-5), états vides sans chiffre inventé.
final class ActiviteEcranTest extends WebTestCase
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

    public function testCA1LaCarteDitLesEffectifsParSemaineEtLeTaux(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        self::assertStringContainsString('Activité des 8 personnes sur les 4 prochaines semaines', $this->texte('[data-section=staffing] .panneau__sous-titre'));
        $lignes = $this->client->getCrawler()->filter('[data-activite] tbody tr')->each(static fn(Crawler $l): array => array_map('trim', $l->filter('th, td')->each(static fn(Crawler $c): string => $c->text())));
        // Semaine +1 : 5 ferme, 1 provisoire, 1 en congés, 1 sans mission → 1 ÷ 7 ; semaine +2 : tout le monde sans mission.
        self::assertSame(['5', '1', '1', '1', '14,29 %', 'À surveiller'], \array_slice($lignes[0], 1));
        self::assertSame(['0', '0', '0', '8', '100,00 %', 'Critique'], \array_slice($lignes[1], 1));
        self::assertCount(4, $lignes);
    }

    public function testCA2LesSemainesOrangeEtRougeSontSignaleesParUnLibelle(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        $alertes = $this->client->getCrawler()->filter('[data-alertes-staffing] li')->each(static fn(Crawler $n): string => trim((string) preg_replace('/\s+/u', ' ', $n->text())));
        self::assertCount(4, $alertes);
        self::assertStringContainsString('À surveiller', $alertes[0]);
        self::assertStringContainsString('intercontrat à 14,3 %', $alertes[0]);
        self::assertStringContainsString('seuil de 10 %', $alertes[0]);
        self::assertStringContainsString('Critique', $alertes[1]);
        self::assertStringContainsString('seuil de 15 %', $alertes[1]);
    }

    public function testLeKpiIntercontratDitLaSemaineLaPlusExposeeAvecSonNiveau(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        $kpi = $this->texte('[data-kpi=intercontrat]');
        // Audit UX S7 n° 6 : le libellé dit la grandeur (la semaine la plus exposée), pas seulement le nom.
        self::assertMatchesRegularExpression('/Intercontrat, semaine la plus exposée \(S\d+\)/', $kpi);
        self::assertStringContainsString('100,0 %', $kpi);
        self::assertStringContainsString('8 personnes sans mission', $kpi);
        self::assertStringContainsString('ADR-009', $kpi);
        self::assertStringContainsString('Critique', $kpi);
    }

    public function testLaMoyenneEtLesCongesAccompagnentLeGraphique(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        $synthese = $this->texte('[data-activite-synthese]');
        self::assertStringContainsString('Moyenne', $synthese);
        self::assertStringContainsString('Critique à 15 %', $synthese);
        self::assertStringContainsString('En congés', $synthese);
        self::assertStringContainsString('0 à 1 pers.', $synthese);
    }

    public function testLeGraphiqueEstUnGraphiqueEnBarresAvecSonTableauAccessible(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        $figure = $this->client->getCrawler()->filter('[data-section=staffing] figure.graphique');
        self::assertCount(1, $figure);
        /** @var array{type: string, categories: list<string>} $options */
        $options = json_decode((string) $figure->attr('data-graphique-options-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('barres', $options['type']);
        self::assertCount(4, $options['categories']);
        self::assertSame(['Semaine', 'Ferme (personnes)', 'Provisoire (personnes)', 'Congés (personnes)', 'Sans mission (personnes)', 'Intercontrat', 'Niveau'], array_map('trim', $figure->filter('thead th')->each(static fn(Crawler $n): string => $n->text())));
        self::assertSelectorExists('[data-section=staffing] details.graphique__donnees');
    }

    public function testCA4AucunMotifNiNomDePersonneSurLEcran(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp');

        $carte = mb_strtolower($this->texte('[data-section=staffing]'));
        self::assertStringNotContainsString('motif', $carte);
        self::assertStringNotContainsString('collaborateur ', $carte);
    }

    public function testCA5UnePersonneNonFacturableNeCompteNiDansLEffectifNiDansLeTaux(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev'), self::lundi(1), '5');
        $support = $this->base->creerCollaborateur('support');
        self::getContainer()->get(Connection::class)->update('collaborateur', ['facturable' => false], ['id' => $support], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
        $this->ouvrir('dominique-dp');

        self::assertStringContainsString('Activité de la personne facturable', $this->texte('[data-section=staffing] .panneau__sous-titre'));
        self::assertStringContainsString('0,00 %', $this->texte('[data-activite] tbody tr:first-child'));
    }

    public function testSansAffectationLaCarteDitQueLeStaffingEstAbsentEtNInventeAucunChiffre(): void
    {
        $this->base->creerCollaborateur('dev');
        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-section=staffing]', 'Aucune donnée de staffing');
        self::assertSelectorNotExists('[data-section=staffing] figure.graphique');
        self::assertStringContainsString('Pas encore de données', $this->texte('[data-kpi=intercontrat]'));
        self::assertSelectorNotExists('[data-alertes-staffing]');
    }

    public function testLeChefDeProjetNeVoitPasLActiviteDeLEntite(): void
    {
        $this->jeu();
        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-section=staffing]');
        self::assertSelectorNotExists('[data-kpi=intercontrat]');
    }

    private function jeu(): void
    {
        $projet = $this->base->creerProjet();
        $personnes = array_map(fn(int $i): string => $this->base->creerCollaborateur('dev'), range(1, 8));
        foreach (\array_slice($personnes, 0, 5) as $personne) {
            $this->base->ajouterAffectation($projet, $personne, self::lundi(1), '5');
        }
        $this->base->ajouterAffectation($projet, $personnes[5], self::lundi(1), '2', 'provisoire');
        $this->base->ajouterAbsence($personnes[6], self::lundi(1), '5');
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }

    private function texte(string $selecteur): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter($selecteur)->first()->text()));
    }

    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
