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

// Étapes de US-023 : mention de fraîcheur par source sur les écrans, et GET /api/v1/sources/fraicheur (mêmes données).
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
