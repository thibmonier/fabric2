<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\Uid\Uuid;

// Étapes de US-004 : relier une clé source à un objet interne, par l'API ou par l'écran.
final class CorrespondanceContext implements Context
{
    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion) {}

    #[Given('la clé :cle de type :type est reliée au collaborateur :code')]
    #[When('je relie la clé :cle de type :type au collaborateur :code par l\'API')]
    public function jeRelieLaCleAuCollaborateur(string $cle, string $type, string $code): void
    {
        $id = $this->connexion->fetchOne('SELECT id FROM collaborateur WHERE code = :code', ['code' => $code]);
        $this->envoyerParLApi($cle, $type, \is_string($id) ? $id : throw new \RuntimeException('Collaborateur ' . $code . ' absent du référentiel.'));
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de la correspondance.');
    }

    #[When('je relie la clé :cle de type :type à un objet inexistant par l\'API')]
    public function jeRelieAUnObjetInexistantParLApi(string $cle, string $type): void
    {
        $this->envoyerParLApi($cle, $type, Uuid::v7()->toRfc4122());
    }

    #[When('je relie la clé :cle de type :type à un objet inexistant par l\'écran')]
    public function jeRelieAUnObjetInexistantParLEcran(string $cle, string $type): void
    {
        $this->navigateur->appeler('GET', '/correspondances');
        $formulaire = $this->navigateur->client()->getCrawler()->selectButton('Enregistrer')->form(['source' => 'csv_everwin', 'type' => $type, 'cle_source' => $cle]);
        $champ = $formulaire->get('id_interne');
        \assert($champ instanceof ChoiceFormField);
        $champ->disableValidation();
        $champ->setValue(Uuid::v7()->toRfc4122());
        $this->navigateur->client()->submit($formulaire);
    }

    #[Then('aucune correspondance n\'est enregistrée')]
    public function aucuneCorrespondance(): void
    {
        Verifier::egal(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM correspondance'), 'Correspondances en base.');
    }

    private function envoyerParLApi(string $cle, string $type, string $idInterne): void
    {
        $this->navigateur->appeler('PUT', '/api/v1/correspondances', json: json_encode(
            ['source' => 'csv_everwin', 'type' => $type, 'cleSource' => $cle, 'idInterne' => $idInterne],
            JSON_THROW_ON_ERROR,
        ));
    }
}
