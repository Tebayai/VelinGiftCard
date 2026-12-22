<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use App\Enum\Theme;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Construit et envoie l'e-mail d'une carte (wireframe E1), puis marque la carte envoyée.
 *
 * Appelé depuis un handler Messenger, donc hors requête HTTP : le lien est construit à
 * partir de `DEFAULT_URI`, sans quoi le destinataire recevrait un lien vers localhost.
 *
 * L'e-mail n'annonce ni le message ni le montant : la carte est la surprise, l'e-mail
 * n'est que l'invitation à l'ouvrir.
 */
final readonly class CardMailer
{
    /** Nom de l'image attachée, repris en `cid:` dans le gabarit. */
    public const string MOTIF_CID = 'motif';

    public function __construct(
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
        private UrlGeneratorInterface $urls,
        #[Autowire(env: 'MAILER_FROM_EMAIL')]
        private string $fromEmail,
        #[Autowire(env: 'MAILER_FROM_NAME')]
        private string $fromName,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    public function send(GiftCard $card): void
    {
        $theme = $card->getTheme();
        $recipientEmail = $card->getRecipientEmail();

        if (null === $theme || null === $recipientEmail) {
            // Impossible depuis le tunnel, qui valide chaque étape : ce serait une carte
            // écrite en base par un autre chemin. On ne devine pas, on s'arrête.
            throw new \LogicException(sprintf('La carte %s est incomplète, elle ne peut pas être envoyée.', $card->getCode()));
        }

        $url = $this->urls->generate(
            'app_card',
            ['code' => $card->getCode()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        $email = (new TemplatedEmail())
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to(new Address($recipientEmail, (string) $card->getRecipientFirstName()))
            ->subject(sprintf('Une attention de la part de %s', $card->getSenderName()))
            ->htmlTemplate('email/card.html.twig')
            ->textTemplate('email/card.txt.twig')
            ->context([
                'recipient_first_name' => $card->getRecipientFirstName(),
                'sender_name' => $card->getSenderName(),
                'url' => $url,
                // Pièce jointe en ligne plutôt qu'URL : beaucoup de clients bloquent
                // les images distantes, et l'adresse publique du site n'existe pas encore.
                'motif_src' => 'cid:'.self::MOTIF_CID,
                'motif_alt' => $theme->illustrationLabel(),
            ]);

        $email->embedFromPath($this->motifPath($theme), self::MOTIF_CID, 'image/png');

        $this->mailer->send($email);

        // Après la remise au transport : si l'envoi échoue, l'exception remonte au
        // handler, le message est rejoué et la carte reste « programmée ».
        $card->markSent();
        $this->entityManager->flush();
    }

    /**
     * Le motif du thème en PNG : les clients mail ne lisent ni SVG ni animation.
     * Les trois images sont fabriquées depuis le composant `CardMotif`, voir le
     * gabarit `templates/email/card.html.twig`.
     */
    public function motifPath(Theme $theme): string
    {
        return sprintf('%s/assets/images/motifs/%s.png', $this->projectDir, $theme->value);
    }
}
