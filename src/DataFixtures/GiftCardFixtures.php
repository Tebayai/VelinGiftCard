<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\GiftCard;
use App\Enum\Theme;
use App\Enum\Tone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Jeu de démonstration : les trois thèmes et les trois statuts, de quoi travailler la
 * carte animée (étape 4) et l'envoi programmé (étape 5) sans repasser par le tunnel.
 *
 * Les codes sont écrits en dur, contrairement à la production où CodeGenerator les tire
 * au hasard : une URL de démonstration stable reste utilisable d'un chargement à l'autre.
 * Ils respectent l'alphabet du générateur (ni 0, ni 1, ni I, L, O, U).
 */
class GiftCardFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        // Reprise fidèle de l'exemple des wireframes (écrans S4 à R2).
        $card = $this->make('K7M2QX9TPA4B', $now->modify('-9 days'))
            ->setTheme(Theme::Classique)
            ->setAmount(50)
            ->setRecipientFirstName('Camille')
            ->setRecipientEmail('camille@exemple.fr')
            ->setSenderName('Yann')
            ->setTone(Tone::Chaleureux)
            ->setExtraDetail('Notre voyage à Lisbonne au printemps dernier.')
            ->setMessage('Pour toi, Camille, avec toute mon affection.');
        $card->markSent($now->modify('-9 days')->modify('+5 minutes'));
        $manager->persist($card);

        // Programmée pour le matin de Noël : la carte que la tâche du Scheduler doit trouver.
        $card = $this->make('3F8NRTVW2HJK', $now->modify('-2 days'))
            ->setTheme(Theme::Noel)
            ->setAmount(100)
            ->setRecipientFirstName('Léa')
            ->setRecipientEmail('lea@exemple.fr')
            ->setSenderName('Marc')
            ->setTone(Tone::Complice)
            ->setExtraDetail('Elle réclame un marché de Noël depuis octobre.')
            ->setMessage('Joyeux Noël, Léa. Le marché de Noël attendra, celui-ci est pour toi.');
        $card->scheduleFor($this->nextChristmasMorning($now));
        $manager->persist($card);

        // Programmée dans quelques minutes : utile pour voir l'envoi partir sans attendre.
        $card = $this->make('9QZD4MXCB7NP', $now->modify('-1 hour'))
            ->setTheme(Theme::Anniversaire)
            ->setAmount(25)
            ->setRecipientFirstName('Noé')
            ->setRecipientEmail('noe@exemple.fr')
            ->setSenderName('Sarah')
            ->setTone(Tone::Complice)
            ->setMessage('Un an de plus, Noé, et toujours la même mauvaise foi au tarot.');
        $card->scheduleFor($now->modify('+10 minutes'));
        $manager->persist($card);

        // Montant libre hors des quatre pastilles, détail facultatif laissé vide.
        $card = $this->make('H2VT6KRY8SFW', $now->modify('-4 days'))
            ->setTheme(Theme::Classique)
            ->setAmount(75)
            ->setRecipientFirstName('Inès')
            ->setRecipientEmail('ines@exemple.fr')
            ->setSenderName('Paul')
            ->setTone(Tone::Solennel)
            ->setMessage('Avec mes félicitations les plus sincères, Inès.');
        $manager->persist($card);

        // Montant maximal, ton solennel, déjà envoyée.
        $card = $this->make('TX7BG2MHV4RS', $now->modify('-30 days'))
            ->setTheme(Theme::Anniversaire)
            ->setAmount(500)
            ->setRecipientFirstName('Hélène')
            ->setRecipientEmail('helene@exemple.fr')
            ->setSenderName('La famille Giraud')
            ->setTone(Tone::Solennel)
            ->setExtraDetail('Ses quatre-vingts ans, entourée de ses petits-enfants.')
            ->setMessage('Quatre-vingts ans, Hélène, et toute une famille qui vous le dit.');
        $card->markSent($now->modify('-30 days')->modify('+2 minutes'));
        $manager->persist($card);

        // Montant minimal, message long : de quoi vérifier la mise en page de la carte.
        $card = $this->make('5NPJ3WQKD9TM', $now->modify('-3 hours'))
            ->setTheme(Theme::Noel)
            ->setAmount(GiftCard::MIN_AMOUNT)
            ->setRecipientFirstName('Tom')
            ->setRecipientEmail('tom@exemple.fr')
            ->setSenderName('Zoé')
            ->setTone(Tone::Chaleureux)
            ->setMessage('Joyeux Noël, Tom. Ce n\'est pas grand-chose, mais c\'est pensé pour toi, et j\'espère que ça te fera sourire un peu.');
        $manager->persist($card);

        $manager->flush();
    }

    private function make(string $code, \DateTimeImmutable $createdAt): GiftCard
    {
        return new GiftCard($code, $createdAt);
    }

    /**
     * Le 25 décembre à 8 h, toujours à venir : sans cela, la fixture deviendrait une
     * carte programmée dans le passé dès le 26 décembre.
     */
    private function nextChristmasMorning(\DateTimeImmutable $now): \DateTimeImmutable
    {
        $christmas = $now->setDate((int) $now->format('Y'), 12, 25)->setTime(8, 0);

        return $christmas > $now ? $christmas : $christmas->modify('+1 year');
    }
}
