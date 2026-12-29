<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageRepository;
use App\Projet\Domain\StatutArbitrage;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-015 : table arbitrage (CHECK cause, options ≥ 2, échéance) et lectures, sur PostgreSQL réel.
final class DbalArbitrageRepositoryTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private string $projet;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->projet = $this->base->creerProjet();
    }

    public function testUneDemandeEstRelueAvecSesOptionsEtSonEcheance(): void
    {
        $this->ajouter('Quoi ?', ['A', 'B', 'C'], '2027-02-05');

        $arbitrage = $this->arbitrages()->duProjet($this->projet)[0];

        self::assertSame(['Quoi ?', ['A', 'B', 'C'], '2027-02-05', StatutArbitrage::Ouverte], [$arbitrage->cause, $arbitrage->options, $arbitrage->echeance->format('Y-m-d'), $arbitrage->statut]);
        self::assertSame('camille-cp', $arbitrage->demandePar);
        self::assertNull($arbitrage->optionRetenue);
    }

    public function testLaReponseEstConserveeAvecSonAuteurEtSaDate(): void
    {
        $demande = $this->ajouter('Quoi ?', ['A', 'B'], '2027-02-05');
        $this->arbitrages()->enregistrer($demande->trancher(2, 'Après la recette', 'dominique-dp', new \DateTimeImmutable('2026-12-29T09:00:00+01:00')));

        $relu = $this->arbitrages()->parId($demande->id);

        self::assertSame([StatutArbitrage::Tranchee, 2, 'Après la recette', 'dominique-dp'], [$relu?->statut, $relu?->optionRetenue, $relu?->reponse, $relu?->reponduPar]);
        self::assertSame('2026-12-29', $relu?->reponduLe?->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
    }

    public function testUnIdentifiantInconnuOuMalFormeNeRendRien(): void
    {
        self::assertNull($this->arbitrages()->parId('pas-un-uuid'));
        self::assertNull($this->arbitrages()->parId('018f0000-0000-7000-8000-000000000000'));
    }

    public function testLesOuvertsSontTousProjetsConfonduEcheanceLaPlusProcheEnPremier(): void
    {
        $autre = $this->base->creerProjet('alex-cp');
        $tard = $this->ajouter('Tard', ['A', 'B'], '2027-03-01');
        $tot = $this->ajouter('Tôt', ['A', 'B'], '2027-01-10', $autre);
        $tranchee = $this->ajouter('Tranchée', ['A', 'B'], '2027-01-01');
        $this->arbitrages()->enregistrer($tranchee->trancher(1, null, 'dominique-dp', new \DateTimeImmutable()));
        $retiree = $this->ajouter('Retirée', ['A', 'B'], '2027-01-02');
        $this->arbitrages()->enregistrer($retiree->retirer());

        $ouverts = $this->arbitrages()->ouverts();

        self::assertSame([$tot->id, $tard->id], array_map(static fn($o): string => $o->arbitrage->id, $ouverts));
        self::assertSame(['Projet 2', 'Client'], [$ouverts[0]->projetNom, str_contains($ouverts[0]->client, 'Client') ? 'Client' : $ouverts[0]->client]);
    }

    public function testLesDemandesDuProjetOuvertesAvantLesTranchesEtSansLesRetirees(): void
    {
        $tranchee = $this->ajouter('Tranchée', ['A', 'B'], '2027-01-01');
        $this->arbitrages()->enregistrer($tranchee->trancher(1, null, 'dominique-dp', new \DateTimeImmutable()));
        $retiree = $this->ajouter('Retirée', ['A', 'B'], '2027-01-02');
        $this->arbitrages()->enregistrer($retiree->retirer());
        $ouverte = $this->ajouter('Ouverte', ['A', 'B'], '2027-03-01');

        self::assertSame([$ouverte->id, $tranchee->id], array_map(static fn(Arbitrage $a): string => $a->id, $this->arbitrages()->duProjet($this->projet)));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function lignesRefusees(): iterable
    {
        yield 'cause vide' => ['  ', '["A","B"]', '2027-02-05'];
        yield 'une seule option' => ['Quoi ?', '["A"]', '2027-02-05'];
        yield 'options qui ne sont pas une liste' => ['Quoi ?', '{"a":"A","b":"B"}', '2027-02-05'];
    }

    #[DataProvider('lignesRefusees')]
    public function testLaBaseRefuseUneDemandeIncomplete(string $cause, string $options, string $echeance): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('arbitrage', $this->ligne($cause, $options, $echeance));
    }

    public function testLaBaseRefuseUneDemandeSansEcheance(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('arbitrage', ['echeance' => null] + $this->ligne('Quoi ?', '["A","B"]', '2027-02-05'));
    }

    public function testLaBaseRefuseUneDemandeTrancheeSansReponse(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('arbitrage', ['statut' => 'tranchee'] + $this->ligne('Quoi ?', '["A","B"]', '2027-02-05'));
    }

    public function testLaBaseRefuseUneOptionRetenueHorsDesOptions(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->insert('arbitrage', ['statut' => 'tranchee', 'option_retenue' => 3, 'repondu_par' => 'dominique-dp', 'repondu_le' => '2026-12-29T09:00:00+01:00'] + $this->ligne('Quoi ?', '["A","B"]', '2027-02-05'));
    }

    /** @return array<string, mixed> */
    private function ligne(string $cause, string $options, string $echeance): array
    {
        return ['id' => '0194f1c2-0005-7000-8000-000000000001', 'projet_id' => $this->projet, 'cause' => $cause, 'options' => $options, 'echeance' => $echeance, 'statut' => 'ouverte', 'demande_par' => 'camille-cp', 'demande_le' => '2026-12-28T09:00:00+01:00'];
    }

    /** @param list<string> $options */
    private function ajouter(string $cause, array $options, string $echeance, ?string $projet = null): Arbitrage
    {
        $arbitrage = Arbitrage::demander($this->arbitrages()->identifiantSuivant(), $projet ?? $this->projet, $cause, $options, new \DateTimeImmutable($echeance, new \DateTimeZone('Europe/Paris')), 'camille-cp', new \DateTimeImmutable('2026-12-28T09:00:00+01:00'));
        $this->arbitrages()->ajouter($arbitrage);

        return $arbitrage;
    }

    private function arbitrages(): ArbitrageRepository
    {
        /** @var ArbitrageRepository */
        return self::getContainer()->get('test.' . ArbitrageRepository::class);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
