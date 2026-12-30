<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\JeuDeDonnees;
use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;

// Étapes de US-002 : déposer un fichier du format commun (écran ou API), laisser le worker le traiter, suivre l'import.
final class ImportContext implements Context
{
    private ?string $fichier = null;
    /** @var array<string, string> version physique (xmin) de chaque temps, notée avant un rejeu */
    private array $versions = [];

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly EntityManagerInterface $entityManager,
        private readonly Connection $connexion,
        private readonly EcritureDonnees $ecriture,
        private readonly SourceRepository $sources,
        private readonly string $dossierDepots,
    ) {}

    #[BeforeScenario]
    public function viderLeDossier(): void
    {
        $this->supprimerLesDepots();
        // Les messages échoués d'une suite précédente (recalculs en échec) ne doivent pas apparaître sur l'écran Imports.
        $this->connexion->executeStatement('DELETE FROM messenger_messages');
    }

    #[AfterScenario]
    public function nettoyer(): void
    {
        $this->supprimerLesDepots();
        if (null !== $this->fichier && is_file($this->fichier)) {
            unlink($this->fichier);
        }
    }

    #[Given('la source :code existe')]
    public function laSourceExiste(string $code): void
    {
        $this->entityManager->persist(new Source(Uuid::v7()->toRfc4122(), $code, 'Export CSV de test'));
        $this->entityManager->flush();
    }

    #[Given('le référentiel de clients, collaborateurs, projets et lots est chargé')]
    public function leReferentielEstCharge(): void
    {
        $source = $this->sources->parCode('csv_everwin') ?? throw new \RuntimeException('Source absente.');
        $this->ecriture->appliquer($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $this->ecriture->appliquer($source, TypeObjet::Collaborateurs, JeuDeDonnees::collaborateurs());
        $this->ecriture->appliquer($source, TypeObjet::Projets, JeuDeDonnees::projets());
        $this->ecriture->appliquer($source, TypeObjet::Lots, JeuDeDonnees::lots());
    }

    #[Given('le dossier des fichiers déposés est vide')]
    public function leDossierEstVide(): void
    {
        Verifier::egal([], $this->depots(), 'Dossier des dépôts.');
    }

    #[Given('un fichier CSV de :nombre lignes de temps au format commun')]
    public function unFichierDeTemps(int $nombre): void
    {
        $this->fichier = $this->ecrire(JeuDeDonnees::csv(JeuDeDonnees::temps($nombre)));
    }

    #[Given('un fichier CSV de :nombre lignes de temps dont la ligne :ligne a :jours jours')]
    public function unFichierDeTempsAvecUneLigneInvalide(int $nombre, int $ligne, string $jours): void
    {
        $lignes = JeuDeDonnees::temps($nombre);
        $lignes[$ligne - 2] = new LigneImport($ligne, array_replace($lignes[$ligne - 2]->valeurs, ['jours' => $jours]));
        $this->fichier = $this->ecrire(JeuDeDonnees::csv(array_values($lignes)));
    }

    #[Given('un fichier CSV de :nombre lignes de temps dont la ligne :ligne cite le collaborateur :code')]
    public function unFichierDeTempsAvecUnCollaborateurInconnu(int $nombre, int $ligne, string $code): void
    {
        $lignes = JeuDeDonnees::temps($nombre);
        $lignes[$ligne - 2] = new LigneImport($ligne, array_replace($lignes[$ligne - 2]->valeurs, ['collaborateur' => $code]));
        $this->fichier = $this->ecrire(JeuDeDonnees::csv(array_values($lignes)));
    }

    #[Given('un lot corrigé de :nombre lignes de temps dont les lignes :a et :b ont :jours jours')]
    public function unLotCorrige(int $nombre, int $a, int $b, string $jours): void
    {
        $lignes = JeuDeDonnees::temps($nombre);
        foreach ([$a, $b] as $numero) {
            $lignes[$numero - 2] = new LigneImport($numero, array_replace($lignes[$numero - 2]->valeurs, ['jours' => $jours]));
        }
        $this->fichier = $this->ecrire(JeuDeDonnees::csv(array_values($lignes)));
    }

    #[Given('un fichier CSV de :nombre lignes de clients dont la ligne :ligne a une clé de plus de 100 caractères')]
    public function unFichierDeClientsAvecUneCleTropLongue(int $nombre, int $ligne): void
    {
        $csv = "cle_source;nom\n";
        for ($i = 1; $i <= $nombre; ++$i) {
            $csv .= ($i === $ligne ? str_repeat('K', 101) : 'N' . $i) . ';Client ' . $i . "\n";
        }
        $this->fichier = $this->ecrire($csv);
    }

    #[Given('je note la version de chaque temps')]
    public function jeNoteLesVersions(): void
    {
        $this->versions = $this->versionsDesTemps();
    }

    #[Given('un fichier CSV sans les en-têtes attendus')]
    public function unFichierSansEnTetes(): void
    {
        $this->fichier = $this->ecrire("id,collaborateur\n1,C1\n");
    }

    #[Given('un fichier CSV de plus de 10 Mo')]
    public function unFichierTropGros(): void
    {
        $this->fichier = $this->ecrire(JeuDeDonnees::csv(JeuDeDonnees::temps(1)));
        (new \SplFileObject($this->fichier, 'r+'))->ftruncate(FichierInvalide::TAILLE_MAX_OCTETS + 1);
    }

    #[When('je dépose ce fichier de type :type pour la source :source par l\'API')]
    public function jeDeposeParLApi(string $type, string $source): void
    {
        $this->navigateur->client()->request(
            'POST',
            'https://localhost/api/v1/imports',
            ['source' => $source, 'type' => $type],
            ['fichier' => new UploadedFile($this->fichierDepose(), 'depot.csv', 'text/csv', null, true)],
            ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data'],
        );
    }

    #[When('je dépose ce fichier de type :type pour la source :source par l\'écran')]
    public function jeDeposeParLEcran(string $type, string $source): void
    {
        $this->navigateur->appeler('GET', '/imports');
        $formulaire = $this->navigateur->client()->getCrawler()->selectButton('Déposer')->form(['source' => $source, 'type' => $type]);
        $champ = $formulaire->get('fichier');
        \assert($champ instanceof FileFormField);
        $champ->upload($this->fichierDepose());
        $this->navigateur->client()->submit($formulaire);
    }

    #[When('le worker traite la file')]
    public function leWorkerTraiteLaFile(): void
    {
        // Les messages sont dans le transport en mémoire du noyau de la dernière requête : on joue ce que ferait « messenger:consume ».
        $conteneur = $this->navigateur->client()->getContainer();
        $transport = $conteneur->get('test.messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);
        $handler = $conteneur->get(ImporterLotHandler::class);

        $messages = $transport->getSent();
        Verifier::egal(1, \count($messages), 'Messages en attente dans la file.');
        $message = $messages[0]->getMessage();
        \assert($message instanceof ImporterLot);
        $handler($message);
    }

    #[When('je rejoue l\'import')]
    public function jeRejoueLImport(): void
    {
        $this->navigateur->appeler('GET', '/imports/' . $this->dernierImport());
        $this->navigateur->client()->submit($this->navigateur->client()->getCrawler()->selectButton('Rejouer')->form());
        Verifier::egal(303, $this->navigateur->reponse()->getStatusCode(), 'Redirection après « Rejouer ».');
    }

    #[When('j\'ouvre le suivi de l\'import à l\'écran')]
    public function jOuvreLeSuiviALEcran(): void
    {
        $this->navigateur->appeler('GET', '/imports/' . $this->dernierImport());
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut du suivi.');
    }

    #[When('je consulte le suivi de l\'import par l\'API')]
    public function jeConsulteLeSuiviParLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/imports/' . $this->dernierImport());
    }

    #[Then('je suis redirigé vers le suivi de l\'import')]
    public function jeSuisRedirigeVersLeSuivi(): void
    {
        Verifier::egal(303, $this->navigateur->reponse()->getStatusCode(), 'Redirection après dépôt.');
        Verifier::egal('/imports/' . $this->dernierImport(), $this->navigateur->reponse()->headers->get('Location'), 'Destination.');
    }

    #[Then('l\'import est au statut :statut')]
    public function lImportEstAuStatut(string $statut): void
    {
        Verifier::egal($statut, $this->connexion->fetchOne('SELECT statut FROM import ORDER BY recu_le DESC LIMIT 1'), 'Statut de l\'import.');
    }

    #[Then(':nombre temps sont enregistrés')]
    public function desTempsSontEnregistres(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM temps'), 'Temps en base.');
    }

    #[Then(':nombre import(s) est/sont enregistré(s)')]
    public function desImportsSontEnregistres(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM import'), 'Imports en base.');
    }

    #[Then(':nombre client(s) est/sont enregistré(s)')]
    public function desClientsSontEnregistres(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM client'), 'Clients en base.');
    }

    #[Then('aucun temps n\'a été réécrit')]
    public function aucunTempsReecrit(): void
    {
        $this->desTempsOntEteReecrits(0);
    }

    #[Then(':nombre temps ont été réécrits')]
    public function desTempsOntEteReecrits(int $nombre): void
    {
        $apres = $this->versionsDesTemps();
        $reecrits = array_filter($apres, fn(string $version, string $cle): bool => ($this->versions[$cle] ?? null) !== $version, ARRAY_FILTER_USE_BOTH);
        Verifier::egal($nombre, \count($reecrits), 'Temps réécrits.');
    }

    #[Then('le fichier déposé est supprimé')]
    public function leFichierEstSupprime(): void
    {
        Verifier::egal([], $this->depots(), 'Fichiers restants.');
    }

    #[Then('rien n\'est écrit')]
    public function rienNEstEcrit(): void
    {
        foreach (['import', 'anomalie', 'temps'] as $table) {
            Verifier::egal(0, $this->connexion->fetchOne(\sprintf('SELECT COUNT(*) FROM %s', $table)), $table);
        }
        Verifier::egal([], $this->depots(), 'Fichiers conservés.');
    }

    #[Then('le détail de la réponse contient :texte')]
    public function leDetailContient(string $texte): void
    {
        $detail = $this->navigateur->reponseJson()['detail'] ?? '';
        Verifier::vrai(\is_string($detail) && str_contains($detail, $texte), \sprintf('Détail attendu avec « %s ».', $texte));
    }

    #[Then('l\'écran affiche le message d\'erreur :texte')]
    public function lEcranAfficheLErreur(string $texte): void
    {
        Verifier::vrai(str_contains($this->navigateur->client()->getCrawler()->filter('[role=alert]')->text(), $texte), 'Message d\'erreur attendu.');
    }

    #[Then('le suivi affiche le statut :libelle')]
    public function leSuiviAfficheLeStatut(string $libelle): void
    {
        Verifier::egal($libelle, $this->navigateur->client()->getCrawler()->filter('[data-statut]')->text(), 'Statut affiché.');
    }

    #[Then('le suivi affiche :nombre lignes')]
    public function leSuiviAfficheLesLignes(int $nombre): void
    {
        Verifier::egal((string) $nombre, $this->navigateur->client()->getCrawler()->filter('[data-lignes]')->text(), 'Nombre de lignes affiché.');
    }

    #[Then('l\'anomalie de la ligne :ligne est résolue')]
    public function lAnomalieEstResolue(int $ligne): void
    {
        Verifier::egal([true], $this->connexion->fetchFirstColumn('SELECT resolue FROM anomalie WHERE ligne = :ligne', ['ligne' => $ligne]), 'Anomalie de la ligne ' . $ligne);
    }

    #[Then('aucune anomalie n\'est enregistrée')]
    public function aucuneAnomalie(): void
    {
        Verifier::egal(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM anomalie'), 'Anomalies en base.');
    }

    #[Then('le suivi indique :nombre anomalie ouverte')]
    public function leSuiviIndiqueLesAnomaliesOuvertes(int $nombre): void
    {
        Verifier::vrai(str_contains($this->navigateur->client()->getCrawler()->filter('#titre-anomalies')->text(), \sprintf('(%d)', $nombre)), 'Nombre d\'anomalies ouvertes.');
    }

    #[Then('le suivi propose d\'actualiser')]
    public function leSuiviProposeDActualiser(): void
    {
        Verifier::egal(1, \count($this->navigateur->client()->getCrawler()->selectLink('Actualiser')), 'Lien Actualiser.');
    }

    #[Then('le suivi affiche l\'anomalie de la ligne :ligne de type :type')]
    public function leSuiviAfficheLAnomalie(int $ligne, string $type): void
    {
        $cellules = $this->navigateur->client()->getCrawler()->filter('[data-anomalie] td')->each(static fn($cellule): string => $cellule->text());
        Verifier::vrai(\in_array((string) $ligne, $cellules, true) && \in_array($type, $cellules, true), 'Anomalie attendue dans le suivi.');
    }

    #[Then(':nombre anomalie de type :type est enregistrée pour la ligne :ligne')]
    public function uneAnomalieEstEnregistree(int $nombre, string $type, int $ligne): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM anomalie WHERE type = :type AND ligne = :ligne', ['type' => $type, 'ligne' => $ligne]), 'Anomalies.');
    }

    /** @return array<string, string> */
    private function versionsDesTemps(): array
    {
        /** @var array<string, string> $versions */
        $versions = $this->connexion->fetchAllKeyValue('SELECT cle_source, xmin::text FROM temps');

        return $versions;
    }

    private function fichierDepose(): string
    {
        return $this->fichier ?? throw new \RuntimeException('Aucun fichier préparé.');
    }

    private function dernierImport(): string
    {
        $id = $this->connexion->fetchOne('SELECT id FROM import ORDER BY recu_le DESC LIMIT 1');

        return \is_string($id) ? $id : throw new \RuntimeException('Aucun import.');
    }

    private function ecrire(string $contenu): string
    {
        $dossier = sys_get_temp_dir() . '/depot-' . bin2hex(random_bytes(4));
        mkdir($dossier);
        $chemin = $dossier . '/depot.csv';
        file_put_contents($chemin, $contenu);

        return $chemin;
    }

    /** @return list<string> */
    private function depots(): array
    {
        return glob($this->dossierDepots . '/*') ?: [];
    }

    private function supprimerLesDepots(): void
    {
        foreach ($this->depots() as $depot) {
            unlink($depot);
        }
    }
}
