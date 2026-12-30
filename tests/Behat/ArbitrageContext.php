<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-015 : demande d'arbitrage (Live Component DemandeArbitrage), réponse du directeur (ReponseArbitrage) et API.
final class ArbitrageContext implements Context
{
    private readonly BaseProjets $base;
    private string $projet = '';
    private ?Crawler $page = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'arbitrage, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->projet = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $this->projet]);
    }

    #[Given('sur l\'arbitrage, une demande ouverte :cause pour le :echeance')]
    public function uneDemandeOuverte(string $cause, string $echeance): void
    {
        $date = \DateTimeImmutable::createFromFormat('!d/m/Y', $echeance) ?: throw new \LogicException('Date invalide.');
        $this->connexion->insert('arbitrage', [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $this->projet,
            'cause' => $cause,
            'options' => json_encode(['Réduire', 'Prolonger'], JSON_THROW_ON_ERROR),
            'echeance' => $date->format('Y-m-d'),
            'statut' => 'ouverte',
            'demande_par' => 'camille-cp',
            'demande_le' => '2026-12-15T09:00:00+01:00',
        ]);
    }

    #[When('sur l\'arbitrage, j\'envoie à l\'écran la demande :cause avec les options :a et :b pour le :echeance')]
    public function jEnvoieLaDemande(string $cause, string $a, string $b, string $echeance): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet . '/arbitrage');
        ComposantLive::appeler($this->navigateur->client(), $this->navigateur->client()->getCrawler(), 'envoyer', ['cause' => $cause, 'optionA' => $a, 'optionB' => $b, 'echeance' => $echeance], 'DemandeArbitrage');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur l\'arbitrage, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur l\'arbitrage, je réponds à l\'écran l\'option :option avec :commentaire')]
    public function jeReponds(int $option, string $commentaire): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page ?? throw new \LogicException('Aucun accueil ouvert.'), 'repondre', ['option' => (string) $option, 'commentaire' => $commentaire], 'ReponseArbitrage');
    }

    #[When('sur l\'arbitrage, j\'appelle l\'API pour demander :cause avec les options :a et :b pour le :echeance')]
    public function jAppelleLApiPourDemander(string $cause, string $a, string $b, string $echeance): void
    {
        $this->poster('/api/v1/projets/' . $this->projet . '/arbitrages', ['cause' => $cause, 'options' => [$a, $b], 'echeance' => $echeance]);
    }

    #[When('sur l\'arbitrage, j\'appelle l\'API pour demander une demande sans cause ni échéance')]
    public function jAppelleLApiIncomplete(): void
    {
        $this->poster('/api/v1/projets/' . $this->projet . '/arbitrages', ['options' => ['A', 'B']]);
    }

    #[When('sur l\'arbitrage, j\'appelle l\'API pour répondre l\'option :option')]
    public function jAppelleLApiPourRepondre(int $option): void
    {
        $this->poster('/api/v1/arbitrages/' . $this->identifiant() . '/reponse', ['option' => $option]);
    }

    #[Then('sur l\'arbitrage, la demande est enregistrée :statut')]
    public function laDemandeEstEnregistree(string $statut): void
    {
        Verifier::egal($statut, $this->connexion->fetchOne('SELECT statut FROM arbitrage'), 'Statut de la demande.');
    }

    #[Then('sur l\'arbitrage, la demande est :statut avec l\'option :option, la réponse :reponse, l\'auteur :auteur et une date')]
    public function laDemandeEstTranchee(string $statut, int $option, string $reponse, string $auteur): void
    {
        $ligne = $this->connexion->fetchAssociative('SELECT statut, option_retenue, reponse, repondu_par, repondu_le FROM arbitrage');
        Verifier::vrai(\is_array($ligne), 'Une demande est enregistrée.');
        Verifier::egal([$statut, $option, $reponse, $auteur], \is_array($ligne) ? [$ligne['statut'], $ligne['option_retenue'], $ligne['reponse'], $ligne['repondu_par']] : null, 'Réponse enregistrée.');
        Verifier::vrai(\is_array($ligne) && \is_string($ligne['repondu_le']) && '' !== $ligne['repondu_le'], 'Date de la réponse.');
    }

    #[Then('sur l\'arbitrage, l\'accueil liste la demande :cause du projet :projet')]
    public function lAccueilListeLaDemande(string $cause, string $projet): void
    {
        $demandes = $this->page()->filter('[data-section=arbitrages] [data-demande]');
        Verifier::egal(1, \count($demandes), 'Demandes listées.');
        Verifier::vrai(str_contains($demandes->text(), $cause) && str_contains($demandes->text(), $projet), 'La demande et son projet sont affichés.');
    }

    #[Then('sur l\'arbitrage, l\'accueil signale la demande :cause en retard')]
    public function lAccueilSignaleLeRetard(string $cause): void
    {
        $demande = $this->page()->filter('[data-section=arbitrages] [data-demande]')->first();
        Verifier::vrai(str_contains($demande->text(), $cause) && str_contains($demande->text(), 'En retard depuis le'), 'La demande est signalée en retard, en texte.');
    }

    #[Then('sur l\'arbitrage, les champs :a, :b et :c affichent un message')]
    public function lesChampsAffichentUnMessage(string $a, string $b, string $c): void
    {
        $selecteurs = ['cause' => 'textarea[data-champ-cause]', 'options' => 'input[data-champ-option-b]', 'echeance' => 'input[data-champ-echeance]'];
        foreach ([$a, $b, $c] as $champ) {
            $noeud = $this->page()->filter($selecteurs[$champ]);
            Verifier::egal('true', $noeud->attr('aria-invalid'), 'Champ ' . $champ . ' invalide.');
            Verifier::vrai(\count($this->page()->filter('#' . $noeud->attr('aria-describedby') . '[role=alert]')) > 0, 'Message lié au champ ' . $champ . '.');
        }
    }

    #[Then('sur l\'arbitrage, aucune demande n\'est enregistrée')]
    public function aucuneDemande(): void
    {
        Verifier::egal(0, $this->base->nombreArbitrages(), 'Demandes enregistrées.');
    }

    #[Then('sur l\'arbitrage, les :nombre demandes enregistrées sont identiques')]
    public function lesDemandesSontIdentiques(int $nombre): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT projet_id, cause, options, echeance, statut, demande_par FROM arbitrage');
        Verifier::egal($nombre, \count($lignes), 'Demandes enregistrées.');
        Verifier::egal($lignes[0], $lignes[1], 'Demande écran et demande API.');
    }

    /** @param array<string, mixed> $corps */
    private function poster(string $chemin, array $corps): void
    {
        $this->navigateur->appeler('POST', $chemin, json: json_encode($corps, JSON_THROW_ON_ERROR));
    }

    private function identifiant(): string
    {
        $id = $this->connexion->fetchOne('SELECT id FROM arbitrage');

        return \is_string($id) ? $id : throw new \LogicException('Aucune demande enregistrée.');
    }

    private function page(): Crawler
    {
        return $this->page ?? throw new \LogicException('Aucune page ouverte.');
    }
}
