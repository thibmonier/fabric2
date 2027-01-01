<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Statut;
use App\Projet\Infrastructure\Doctrine\DbalSanteProjets;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\JournalEnMemoire;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// Sprint 8, audit technique : la santé calculée n'est plus perdue en silence quand le fait du jour n'existe pas.
final class DbalSanteProjetsTest extends KernelTestCase
{
    use ResetDatabase;

    private Connection $connexion;
    private JournalEnMemoire $journal;
    private DbalSanteProjets $sante;
    private string $projet;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->journal = new JournalEnMemoire();
        $this->sante = new DbalSanteProjets($this->connexion, $this->journal);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet();
    }

    public function testLaSanteEstEcriteSurLeFaitDuJourSansRienJournaliser(): void
    {
        $this->connexion->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => '2027-01-05', 'consomme_jours' => '1', 'raf_jours' => '9', 'statut_calcule' => 'complet']);

        $this->sante->enregistrer($this->projet, new \DateTimeImmutable('2027-01-05'), Statut::Rouge);

        self::assertSame([$this->projet => Statut::Rouge], $this->sante->dernieres([$this->projet]));
        self::assertSame([], $this->journal->santesPerdues);
    }

    public function testSansFaitDuJourLaSanteNEstPasEcriteEtLaPerteEstJournalisee(): void
    {
        $this->sante->enregistrer($this->projet, new \DateTimeImmutable('2027-01-05'), Statut::Rouge);

        self::assertSame([], $this->sante->dernieres([$this->projet]));
        self::assertSame([$this->projet], $this->journal->santesPerdues);
    }
}
