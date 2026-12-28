<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use PHPUnit\Framework\Assert;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

// Navigateur HTTP partagé par les scénarios : le même client sert l'écran et l'API.
final class NavigateurContext implements Context
{
    public function __construct(private readonly KernelBrowser $client) {}

    #[When('j\'appelle :methode :chemin')]
    public function jAppelle(string $methode, string $chemin): void
    {
        $this->client->request($methode, $chemin, server: ['HTTPS' => 'on']);
    }

    #[Then('la réponse a le statut :statut')]
    public function laReponseALeStatut(int $statut): void
    {
        Assert::assertSame($statut, $this->client->getResponse()->getStatusCode());
    }

    #[Then('la réponse JSON contient :cle égal à :valeur')]
    public function laReponseJsonContient(string $cle, string $valeur): void
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        Assert::assertIsArray($donnees);
        Assert::assertSame($valeur, $donnees[$cle] ?? null);
    }
}
