<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Doctrine\DbalFraicheurSources;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsRepository;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\CiblesBuRepository;
use App\Statistiques\Domain\SeuilsOccupationRepository;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-053 : seuils lus à l'horloge injectée, libellés d'intercontrat, état vide de Finance. Phrases préfixées « sur les constats mineurs ».
final class ConstatsMineursContext implements Context
{
    private bool $fraicheurAncienne = false;
    private ?string $tace = null;
    private string $sousCharge = '';
    private int $orangeEcheance = 0;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly Horloge $horloge,
        private readonly CiblesBuRepository $cibles,
        private readonly SeuilsOccupationRepository $occupation,
        private readonly SeuilsRepository $seuils,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Given('sur les constats mineurs, des seuils valables seulement à partir du :jour sont posés')]
    public function desSeuilsPlusTard(string $jour): void
    {
        $depuis = (\DateTimeImmutable::createFromFormat('!d/m/Y', $jour) ?: throw new \LogicException('Date attendue : jj/mm/aaaa.'))->format('Y-m-d');
        $this->connexion->executeStatement("DELETE FROM seuil WHERE regle IN ('source_ancienne', 'tace_cible')");
        foreach ([['source_ancienne', 'orange', '30', 'jours'], ['tace_cible', 'cible', '99', 'pct'], ['occupation_sous_charge', 'cible', '70', 'pct'], [RegleEcheanceNonFacturee::CODE, 'orange', '7', 'jours']] as [$regle, $niveau, $valeur, $unite]) {
            $this->connexion->insert('seuil', ['regle' => $regle, 'niveau' => $niveau, 'valeur' => $valeur, 'unite' => $unite, 'valide_depuis' => $depuis]);
        }
        (new SourcesFixtures())->load($this->entityManager);
        $this->importerFloatIlYaSeptJours();
    }

    #[When('sur les constats mineurs, les lectures de seuils sont exécutées')]
    public function lesLecturesSontExecutees(): void
    {
        $fraicheur = new DbalFraicheurSources($this->connexion, $this->horloge);
        foreach ($fraicheur->parSource() as $source) {
            'float_api' === $source->code && $this->fraicheurAncienne = $source->ancienne;
        }
        $this->tace = $this->cibles->cibles()->taceMin?->enTexte();
        $this->sousCharge = $this->occupation->seuils()->sousCharge->enTexte();
        $this->orangeEcheance = $this->seuils->echeanceNonFacturee()->orangeJours;
    }

    #[Then('sur les constats mineurs, aucune lecture n\'applique ces seuils')]
    public function aucuneLectureNAppliqueCesSeuils(): void
    {
        Verifier::vrai($this->fraicheurAncienne, 'Fraîcheur : le repli de 2 jours s\'applique, pas le seuil de 30 jours.');
        Verifier::egal(null, $this->tace, 'Cible de TACE non appliquée.');
        Verifier::egal('80.00', $this->sousCharge, 'Seuil d\'occupation non appliqué.');
        Verifier::egal(5, $this->orangeEcheance, 'Seuil d\'échéance non appliqué.');
    }

    #[Then('sur les constats mineurs, le chiffre :code de la BU s\'intitule :libelle')]
    public function leChiffreSIntitule(string $code, string $libelle): void
    {
        $chiffres = $this->navigateur->reponseJson()['chiffres'] ?? [];
        \assert(\is_array($chiffres));
        foreach ($chiffres as $chiffre) {
            if (\is_array($chiffre) && ($chiffre['code'] ?? null) === $code) {
                Verifier::egal($libelle, $chiffre['libelle'] ?? null, 'Libellé du chiffre ' . $code . '.');

                return;
            }
        }

        throw new \LogicException('Chiffre absent de la réponse : ' . $code);
    }

    #[When('sur les constats mineurs, j\'ouvre l\'écran Imports')]
    public function jOuvreLEcranImports(): void
    {
        $this->navigateur->appeler('GET', '/imports');
    }

    #[Then('sur les constats mineurs, le bouton de la carte Float indique « En cours » et la carte se rafraîchit seule')]
    public function laCarteFloatSeRafraichitSeule(): void
    {
        $page = new Crawler($this->navigateur->reponse()->getContent() ?: '');
        $bouton = $page->filter('[data-source-float] button[aria-disabled=true][aria-busy=true]');
        Verifier::egal(1, \count($bouton), 'Bouton en attente.');
        Verifier::egal('En cours', trim($bouton->text()), 'Libellé du bouton.');
        Verifier::egal(1, \count($page->filter('turbo-frame#source-float[data-controller="suivi-import"] [data-suivi-termine="non"]')), 'Rafraîchissement actif.');
        Verifier::egal(1, \count($page->filter('turbo-frame#source-float [role=status][data-flash-float] a[href^="/imports/"]')), 'Message de lancement avec lien de suivi.');
    }

    #[Then('sur les constats mineurs, la carte Float ne se rafraîchit plus et le bouton est de nouveau actif')]
    public function laCarteFloatNeSeRafraichitPlus(): void
    {
        $page = new Crawler($this->navigateur->reponse()->getContent() ?: '');
        Verifier::egal(1, \count($page->filter('turbo-frame#source-float [data-suivi-termine="oui"]')), 'Import terminé.');
        Verifier::egal(0, \count($page->filter('turbo-frame#source-float[data-controller]')), 'Plus de rafraîchissement.');
        Verifier::egal(0, \count($page->filter('[data-source-float] button[aria-disabled=true]')), 'Bouton actif.');
    }

    #[Then('sur les constats mineurs, l\'écran Finance affiche « Aucune donnée à afficher »')]
    public function lEcranFinanceEstVide(): void
    {
        $vide = (new Crawler($this->navigateur->reponse()->getContent() ?: ''))->filter('[data-finance-vide]');
        Verifier::egal(1, \count($vide), 'Carte d\'état vide.');
        Verifier::vrai(str_contains($vide->text(), 'Aucune donnée à afficher'), 'La carte dit « Aucune donnée à afficher ».');
    }

    private function importerFloatIlYaSeptJours(): void
    {
        $source = $this->sources->parCode('float_api') ?? throw new \LogicException('float_api absente.');
        $date = $this->horloge->maintenant()->modify('-7 days');
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        $import->appliquer(10, $date);
        $this->imports->enregistrer($import);
    }
}
