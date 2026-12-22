<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\Theme;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Requirement\EnumRequirement;

/**
 * Catalogue vivant des composants de l'interface.
 *
 * Outil de travail, pas un écran du parcours. La condition de route écarte
 * le seul environnement où la page n'a rien à faire : la production, où elle
 * renvoie 404. Elle reste donc disponible en test, ce qui permet de s'en
 * servir comme test de fumée : la page instancie tous les composants, dans
 * tous leurs états.
 */
#[Route(condition: "env('APP_ENV') !== 'prod'")]
final class StyleguideController extends AbstractController
{
    #[Route(path: '/_styleguide', name: 'app_styleguide', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('styleguide/index.html.twig');
    }

    /**
     * L'e-mail du destinataire, tel qu'il sera rendu, avec des données de démonstration.
     *
     * Le gabarit est le même qu'à l'envoi ; seule l'image change de source : ici une
     * URL, là une pièce jointe `cid:`, que le navigateur ne saurait pas afficher.
     */
    #[Route(
        path: '/_styleguide/email/{theme}',
        name: 'app_styleguide_email',
        requirements: ['theme' => new EnumRequirement(Theme::class)],
        methods: ['GET'],
    )]
    public function email(Theme $theme, Packages $assets): Response
    {
        return $this->render('email/card.html.twig', [
            'recipient_first_name' => 'Camille',
            'sender_name' => 'Julien',
            'url' => $this->generateUrl('app_card', ['code' => 'K7M2QX9TPA4B'], UrlGeneratorInterface::ABSOLUTE_URL),
            'motif_src' => $assets->getUrl('images/motifs/'.$theme->value.'.png'),
            'motif_alt' => $theme->illustrationLabel(),
        ]);
    }

    /**
     * Le gabarit du PDF, rendu en HTML avec des données de démonstration : c'est le
     * seul moyen de le retoucher sans relancer Dompdf à chaque essai. Mêmes réserves
     * que pour l'e-mail : seules les adresses des images et des polices changent.
     */
    #[Route(
        path: '/_styleguide/pdf/{theme}',
        name: 'app_styleguide_pdf',
        requirements: ['theme' => new EnumRequirement(Theme::class)],
        methods: ['GET'],
    )]
    public function pdf(Theme $theme, Packages $assets): Response
    {
        return $this->render('pdf/card.html.twig', [
            'code' => 'K7M2-QX9T-PA4B',
            'message' => 'Pour toi, Camille, avec toute mon affection.',
            'amount' => 50,
            'sender_name' => 'Julien',
            'motif_path' => $assets->getUrl('images/motifs/'.$theme->value.'.png'),
            'motif_alt' => $theme->illustrationLabel(),
            'fonts' => [
                'titre' => $assets->getUrl('fonts/CormorantGaramond-SemiBold.ttf'),
                'titre_italique' => $assets->getUrl('fonts/CormorantGaramond-MediumItalic.ttf'),
                'corps' => $assets->getUrl('fonts/Jost-Regular.ttf'),
            ],
        ]);
    }

    /**
     * L'image d'aperçu des liens partagés, en SVG : c'est la source de
     * `public/og-image.png`. La commande de capture est en tête du gabarit.
     */
    #[Route(path: '/_styleguide/og.svg', name: 'app_styleguide_og', methods: ['GET'])]
    public function og(): Response
    {
        return new Response(
            $this->renderView('styleguide/og.svg.twig'),
            headers: ['Content-Type' => 'image/svg+xml'],
        );
    }

    /**
     * Le motif seul sur un carré bordeaux : c'est la source des PNG de l'e-mail.
     * Une capture de cette image donne le PNG, qui ne peut donc pas diverger du
     * composant. La commande est en tête de `templates/email/card.html.twig`.
     */
    #[Route(
        path: '/_styleguide/motif/{theme}.svg',
        name: 'app_styleguide_motif',
        requirements: ['theme' => new EnumRequirement(Theme::class)],
        methods: ['GET'],
    )]
    public function motif(Theme $theme): Response
    {
        return new Response(
            $this->renderView('styleguide/motif.svg.twig', ['theme' => $theme]),
            headers: ['Content-Type' => 'image/svg+xml'],
        );
    }
}
