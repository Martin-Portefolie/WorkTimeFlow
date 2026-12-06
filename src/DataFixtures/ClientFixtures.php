<?php

namespace App\DataFixtures;

use App\Entity\Client;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ClientFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $clientNames = [
            'Viden Djurs',
            'Yellow Cola Company',
            'FOO BAR ApS',
            'HEST TEST Company',
            'Nordhavn Design',
            'Fjord & Form',
            'Skovlys Rådgivning',
            'Vestkystens Byggeri',
            'Odense Kulturhus',
            'Malmö Digital Studio',
            'Nordic Field Services',
            'Green Office Lab',
            'Bornholm Madværksted',
            'Lillebælt Teknik',
            'Kystlinjen Events',
            'Blue Banana Bureau',
            'Kaffe & Kode ApS',
            'Rocket Potato Labs',
            'Pink Penguin Studio',
            'Mandagsmaskinen A/S',
            'Cloudy Carrot Company',
            'Pixel Pølse Produktion',
            'Det Flyvende Skrivebord',
            'Nørd & Nabo',
            'Orange Elephant Agency',
            'Tirsdagens Tømrerfirma',
            'Moonlight Møbler',
            'Rødgrød Robotics',
            'The Quiet Viking',
            'Klods Hans Consulting',
            'Lynhurtig Langsom ApS',
            'Happy Hammer Company',
            'Socks & Software',
            'Golden Goose Group',
            'Bølgepapir & Partners',
            'Funky Frokostordning',
            'Nattevagtens Netværk',
            'Grøn Giraf Gartneri',
            'Super Sofa Service',
            'The Daily Donut',
            'Kold Kaffe Collective',
            'Ninja Noodle Nordic',
            'Pærelet Produktion',
            'Havfruens Håndværk',
            'Bacon & Bytes',
            'Lilla Lama Logistik',
            'Skæv Streg Arkitekter',
            'Turbo Turtle Transport',
            'Weekend Warrior Works',
            'Zebra Zone ApS',
        ];

        $contactNames = [
            'Troels Jensen',
            'Maja Holm',
            'Jonas Mikkelsen',
            'Sofie Lund',
            'Emil Kristensen',
            'Freja Andersen',
            'Elsa Lindberg',
            'Noah Berg',
            'Leonie Wagner',
            'Alma Kofoed',
        ];

        $locations = [
            ['N P Josiassens Vej', '8500', 'Grenå', 'Danmark'],
            ['Århusgade', '2100', 'København Ø', 'Danmark'],
            ['Havnepladsen', '9000', 'Aalborg', 'Danmark'],
            ['Silkeborgvej', '8000', 'Aarhus C', 'Danmark'],
            ['Stormgade', '6700', 'Esbjerg', 'Danmark'],
            ['Kulturstrædet', '5000', 'Odense C', 'Danmark'],
            ['Stora Nygatan', '211 37', 'Malmö', 'Sverige'],
            ['Karl Johans gate', '0154', 'Oslo', 'Norge'],
            ['Friedrichstraße', '10969', 'Berlin', 'Tyskland'],
            ['Store Torv', '3700', 'Rønne', 'Danmark'],
        ];

        foreach ($clientNames as $clientIndex => $clientName) {
            $contactName = $contactNames[$clientIndex % count($contactNames)];
            [$street, $postalCode, $city, $country] = $locations[$clientIndex % count($locations)];
            $clientNumber = $clientIndex + 1;

            $client = (new Client())
                ->setName($clientName)
                ->setAdress(0 === $clientNumber % 11 ? null : sprintf('%s %d', $street, $clientNumber + 3))
                ->setPostalCode(0 === $clientNumber % 13 ? null : $postalCode)
                ->setCity(0 === $clientNumber % 17 ? null : $city)
                ->setCountry(0 === $clientNumber % 19 ? null : $country)
                ->setContactPerson($contactName)
                ->setContactEmail(sprintf('client%02d@example.test', $clientNumber))
                ->setContactPhone(sprintf('+45 20 %02d %02d %02d', $clientNumber, $clientNumber + 10, $clientNumber + 20));

            $manager->persist($client);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            RateFixtures::class,
        ];
    }
}
