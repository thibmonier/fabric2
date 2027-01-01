<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Doctrine\DbalFraicheurSources;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Infrastructure\Doctrine\DbalSeuilsRepository;
use App\Statistiques\Infrastructure\Doctrine\DbalCiblesBuRepository;
use App\Statistiques\Infrastructure\Doctrine\DbalSeuilsOccupationRepository;
use App\Tests\Support\Integration\HorlogeFixe;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-053 CA-1 : un seuil valide à partir du 1er juin 2026 est « demain » pour l'horloge injectée (1er janvier 2020) et « hier » pour le serveur.
final class SeuilsALHorlogeInjecteeTest extends KernelTestCase
{
    use ResetDatabase;

    private const string HORLOGE = '2020-01-01 10:00:00+01:00';
    private const string DEMAIN_POUR_L_HORLOGE = '2026-06-01';

    public function testLaFraicheurIgnoreUnSeuilPasEncoreValideSelonLHorloge(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle = 'source_ancienne'");
        $this->poser('source_ancienne', 'orange', '30', 'jours');
        $this->importer('2019-12-25 06:00:00+01:00');

        $float = null;
        foreach ($this->fraicheur()->parSource() as $source) {
            'float_api' === $source->code && $float = $source;
        }

        self::assertTrue($float?->ancienne, 'Sept jours d\'ancienneté dépassent le repli de 2 jours : le seuil de 30 jours n\'est pas encore valide.');
    }

    public function testLesCiblesDeLaBuIgnorentUneCiblePasEncoreValide(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle = 'tace_cible'");
        $this->poser('tace_cible', 'cible', '99', 'pct');

        $cibles = (new DbalCiblesBuRepository($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::HORLOGE))))->cibles();

        self::assertNull($cibles->taceMin);
    }

    public function testLesSeuilsDOccupationIgnorentUneVersionPasEncoreValide(): void
    {
        $this->poser('occupation_sous_charge', 'cible', '70', 'pct');

        $seuils = (new DbalSeuilsOccupationRepository($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::HORLOGE))))->seuils();

        self::assertSame('80.00', $seuils->sousCharge->enTexte());
    }

    public function testLesReglesDAlerteIgnorentUnSeuilPasEncoreValide(): void
    {
        $this->poser(RegleEcheanceNonFacturee::CODE, 'orange', '7', 'jours');

        $depot = new DbalSeuilsRepository($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::HORLOGE)));

        self::assertSame(5, $depot->echeanceNonFacturee()->orangeJours);
    }

    private function fraicheur(): DbalFraicheurSources
    {
        return new DbalFraicheurSources($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::HORLOGE)));
    }

    private function poser(string $regle, string $niveau, string $valeur, string $unite): void
    {
        $this->connexion()->executeStatement('INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES (?, ?, ?, ?, ?)', [$regle, $niveau, $valeur, $unite, self::DEMAIN_POUR_L_HORLOGE]);
    }

    private function importer(string $le): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api absente.');
        $date = new \DateTimeImmutable($le);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        $import->appliquer(10, $date);
        $imports->enregistrer($import);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
