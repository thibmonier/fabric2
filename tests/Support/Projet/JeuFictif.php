<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\Doctrine\DoctrineTransaction;
use App\Integration\Infrastructure\Fixtures\GabaritDates;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\StockageEnMemoire;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/** Charge le jeu fictif `fixtures/csv/` (12 projets, 3 par CP) par le vrai traitement d'import, sans file ni stockage. */
final class JeuFictif
{
    private const array FICHIERS = ['01-clients' => TypeObjet::Clients, '02-collaborateurs' => TypeObjet::Collaborateurs, '03-projets' => TypeObjet::Projets, '04-lots' => TypeObjet::Lots, '05-temps' => TypeObjet::Temps, '06-couts-profil' => TypeObjet::CoutsProfil];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImportRepository $imports,
        private readonly SourceAdapter $adaptateur,
        private readonly EcritureDonnees $ecriture,
    ) {}

    public function charger(): void
    {
        $source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV de test');
        $this->entityManager->persist($source);
        $this->entityManager->flush();

        foreach (self::FICHIERS as $nom => $type) {
            $this->importer($source, $type, $this->resoudre(\dirname(__DIR__, 3) . '/fixtures/csv/' . $nom . '.csv'));
        }
    }

    /** Les gabarits sont datés par rapport à la semaine courante : on importe une copie aux dates résolues, jamais le fichier du dépôt. */
    private function resoudre(string $gabarit): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'jeu') ?: throw new \RuntimeException('Fichier temporaire impossible.');
        file_put_contents($chemin, GabaritDates::resoudre((string) file_get_contents($gabarit), HorlogeFigee::instant()));

        return $chemin;
    }

    private function importer(Source $source, TypeObjet $type, string $chemin): void
    {
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, $type, new \DateTimeImmutable());
        $this->imports->enregistrer($import);

        $handler = new ImporterLotHandler($this->imports, $this->adaptateur, new ValidateurLigne(), $this->ecriture, new StockageEnMemoire(), new HorlogeFixe(), new DoctrineTransaction($this->entityManager->getConnection()), new ProjetsModifiesEnMemoire());
        $handler(new ImporterLot($import->id, $chemin));
    }
}
