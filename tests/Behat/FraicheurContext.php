<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-023 et US-068 : mention de fraîcheur par source sur les écrans, et GET /api/v1/sources/fraicheur (mêmes données).
// Toutes les phrases commencent par « sur la fraîcheur » : elles ne se confondent pas avec celles des autres écrans.
final class FraicheurContext implements Context
{
    private const array CODES = ['Everwin' => 'csv_everwin', 'Float' => 'float_api'];

    /** @var list<array<string, mixed>> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion) {}

    #[Given('sur la fraîcheur, la source :source a un import :statut :quand')]
    public function unImport(string $source, string $statut, string $quand): void
    {
        $instant = (HorlogeFigee::relatif($quand))->format('Y-m-d\TH:i:sP');
        $this->connexion->insert('import', [
            'id' => Uuid::v7()->toRfc4122(), 'type_objet' => 'affectations', 'statut' => 'applique' === $statut ? 'applique' : 'rejete', 'lignes' => 1,
            'recu_le' => $instant, 'applique_le' => 'applique' === $statut ? $instant : null, 'source_id' => $this->source($source),
        ]);
    }

    #[When('sur la fraîcheur, j\'ouvre :ecran')]
    public function jOuvre(string $ecran): void
    {
        $this->navigateur->appeler('GET', $ecran);
    }

    #[When('sur la fraîcheur, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/sources/fraicheur');
        /** @var list<array<string, mixed>> $liste */
        $liste = array_values($this->navigateur->reponseJson());
        $this->api = $liste;
    }

    #[Then('sur la fraîcheur, la mention dit :texte')]
    public function laMentionDit(string $texte): void
    {
        $mention = $this->mention();
        Verifier::vrai(str_contains($mention, $texte), \sprintf('La mention dit « %s » (obtenu « %s »).', $texte, $mention));
    }

    #[Then('sur la fraîcheur, la mention ne dit pas :texte')]
    public function laMentionNeDitPas(string $texte): void
    {
        Verifier::vrai(!str_contains($this->mention(), $texte), \sprintf('La mention ne dit pas « %s ».', $texte));
    }

    #[Then('sur la fraîcheur, l\'API donne pour :source la date du :jour')]
    public function lApiDonne(string $source, string $jour): void
    {
        $code = self::CODES[$source] ?? $source;
        $ligne = array_values(array_filter($this->api, static fn(array $l): bool => ($l['code'] ?? null) === $code))[0] ?? [];
        $date = $ligne['derniereImportLe'] ?? null;
        Verifier::vrai(\is_string($date) && str_starts_with((new \DateTimeImmutable($date))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'), $jour), \sprintf('L\'API donne le %s pour %s (obtenu %s).', $jour, $source, json_encode($ligne)));
    }

    #[Given('sur la fraîcheur, la source :source n\'a jamais rien livré')]
    public function jamaisRienLivre(string $source): void
    {
        $this->source($source);
    }

    #[Then('sur la fraîcheur, le bandeau dit :texte')]
    public function leBandeauDit(string $texte): void
    {
        $bandeaux = $this->bandeaux();
        Verifier::vrai(str_contains($bandeaux, $texte), \sprintf('Le bandeau dit « %s » (obtenu « %s »).', $texte, $bandeaux));
    }

    #[Then('sur la fraîcheur, le bandeau ne nomme pas :texte')]
    public function leBandeauNeNommePas(string $texte): void
    {
        Verifier::vrai(!str_contains($this->bandeaux(), $texte), \sprintf('Le bandeau ne dit pas « %s ».', $texte));
    }

    #[Then('sur la fraîcheur, aucun bandeau n\'est affiché')]
    public function aucunBandeau(): void
    {
        Verifier::egal(0, $this->noeuds('[data-bandeau-sources]')->count(), 'Bandeaux de source affichés.');
    }

    #[Then('sur la fraîcheur, le bandeau renvoie vers les imports')]
    public function leBandeauRenvoieVersImports(): void
    {
        Verifier::egal(1, $this->noeuds('[data-bandeau-sources] a[href="/imports"]')->count(), 'Lien vers Imports.');
    }

    #[Then('sur la fraîcheur, le bandeau ne renvoie pas vers les imports')]
    public function leBandeauNeRenvoiePasVersImports(): void
    {
        Verifier::egal(0, $this->noeuds('[data-bandeau-sources] a[href="/imports"]')->count(), 'Lien vers Imports.');
    }

    #[Then('sur la fraîcheur, la mention de :source dit :texte')]
    public function laMentionDeDit(string $source, string $texte): void
    {
        $mention = $this->mentionDe($source);
        Verifier::vrai(str_contains($mention, $texte), \sprintf('La mention de %s dit « %s » (obtenu « %s »).', $source, $texte, $mention));
    }

    #[Then('sur la fraîcheur, la mention de :source ne dit pas :texte')]
    public function laMentionDeNeDitPas(string $source, string $texte): void
    {
        Verifier::vrai(!str_contains($this->mentionDe($source), $texte), \sprintf('La mention de %s ne dit pas « %s ».', $source, $texte));
    }

    #[Then('sur la fraîcheur, l\'API donne pour :source indisponible avec la raison :raison et la dernière valeur du :jour')]
    public function lApiIndisponible(string $source, string $raison, string $jour): void
    {
        $ligne = $this->ligneApi($source);
        Verifier::egal(false, $ligne['disponible'] ?? null, 'disponible pour ' . $source);
        Verifier::egal($raison, $ligne['raison'] ?? null, 'raison pour ' . $source);
        $valeur = $ligne['derniereValeurConnue'] ?? null;
        Verifier::vrai(\is_string($valeur) && str_starts_with((new \DateTimeImmutable($valeur))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'), $jour), 'Dernière valeur connue du ' . $jour . ' (obtenu ' . json_encode($ligne) . ').');
    }

    #[Then('sur la fraîcheur, l\'API donne pour :source disponible')]
    public function lApiDisponible(string $source): void
    {
        $ligne = $this->ligneApi($source);
        Verifier::egal(true, $ligne['disponible'] ?? null, 'disponible pour ' . $source);
        Verifier::egal(null, $ligne['raison'] ?? null, 'raison pour ' . $source);
    }

    /** @return array<string, mixed> */
    private function ligneApi(string $source): array
    {
        $code = self::CODES[$source] ?? $source;

        return array_values(array_filter($this->api, static fn(array $l): bool => ($l['code'] ?? null) === $code))[0] ?? [];
    }

    private function bandeaux(): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->noeuds('[data-bandeau-sources]')->each(static fn(Crawler $n): string => $n->text()) ? implode(' ', $this->noeuds('[data-bandeau-sources]')->each(static fn(Crawler $n): string => $n->text())) : ''));
    }

    private function mentionDe(string $source): string
    {
        $cle = strtolower($source);
        $noeud = $this->noeuds(\sprintf('[data-fraicheur-source="%s"]', $cle));
        Verifier::vrai($noeud->count() > 0, 'La mention de ' . $source . ' est affichée.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }

    private function noeuds(string $selecteur): Crawler
    {
        return (new Crawler($this->navigateur->reponse()->getContent() ?: ''))->filter($selecteur);
    }

    private function mention(): string
    {
        $noeud = (new Crawler($this->navigateur->reponse()->getContent() ?: ''))->filter('[data-fraicheur]');
        Verifier::vrai($noeud->count() > 0, 'La mention de fraîcheur est affichée.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }

    private function source(string $nom): string
    {
        $code = self::CODES[$nom] ?? throw new \InvalidArgumentException($nom);
        $id = $this->connexion->fetchOne('SELECT id FROM source WHERE code = ?', [$code]);
        if (false === $id) {
            $id = Uuid::v7()->toRfc4122();
            $this->connexion->insert('source', ['id' => $id, 'code' => $code, 'libelle' => $nom]);
        }

        return \is_string($id) ? $id : throw new \LogicException('Identifiant de source attendu.');
    }
}
