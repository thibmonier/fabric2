<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\ProchainesEcheancesRepository;
use App\Projet\Domain\TypeEcheance;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-055 (PostgreSQL réel) : jalons et facturations non facturées des projets autorisés, dans la fenêtre, triés, limités, en une requête.
final class ProchainesEcheancesDbalTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testJalonsEtFacturationsSontTriesParDateEtBornesParLaFenetre(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->creerJalon($projet, '2027-01-20', 'Recette');
        $this->base->creerJalon($projet, '2027-01-03', 'Passé');
        $this->base->creerJalon($projet, '2027-02-20', 'Trop loin');
        $this->base->ajouterEcheance($projet, 'Facture 2', '2027-01-10', '1000.00', 'a_facturer');
        $this->base->ajouterEcheance($projet, 'Facture déjà faite', '2027-01-12', '1000.00', 'facturee', '2027-01-12');

        $lignes = $this->lire([$projet], '2027-01-05', '2027-02-05', 5);

        self::assertSame(
            [['2027-01-10', TypeEcheance::Facturation, 'Facture 2'], ['2027-01-20', TypeEcheance::Jalon, 'Recette']],
            array_map(static fn($e): array => [$e->date->format('Y-m-d'), $e->type, $e->libelle], $lignes),
        );
        self::assertSame('Projet 1', $lignes[0]->projetNom);
    }

    public function testSeulsLesProjetsAutorisesSontLus(): void
    {
        $mien = $this->base->creerProjet('camille-cp');
        $autre = $this->base->creerProjet('alex-cp');
        $this->base->creerJalon($mien, '2027-01-20', 'Le mien');
        $this->base->creerJalon($autre, '2027-01-21', 'L\'autre');

        $libelles = array_map(static fn($e): string => $e->libelle, $this->lire([$mien], '2027-01-05', '2027-02-05', 5));

        self::assertSame(['Le mien'], $libelles);
    }

    public function testLaLimiteCoupeApresLesPlusProches(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        foreach (range(10, 16) as $jour) {
            $this->base->creerJalon($projet, '2027-01-' . $jour, 'J' . $jour);
        }

        self::assertSame(['J10', 'J11', 'J12'], array_map(static fn($e): string => $e->libelle, $this->lire([$projet], '2027-01-05', '2027-02-05', 3)));
    }

    public function testSansProjetLaRequeteNEstPasFaite(): void
    {
        self::assertSame([], $this->lire([], '2027-01-05', '2027-02-05', 5));
    }

    /**
     * @param list<string> $projets
     *
     * @return list<\App\Projet\Domain\EcheanceAVenir>
     */
    private function lire(array $projets, string $depuis, string $avant, int $limite): array
    {
        /** @var ProchainesEcheancesRepository $depot */
        $depot = self::getContainer()->get('test.' . ProchainesEcheancesRepository::class);

        return $depot->jalonsEtFacturations($projets, new \DateTimeImmutable($depuis), new \DateTimeImmutable($avant), $limite);
    }
}
