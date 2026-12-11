<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Catalogue vivant des composants de l'interface.
 *
 * Outil de travail, pas un écran du parcours. La condition de route écarte
 * le seul environnement où la page n'a rien à faire : la production, où elle
 * renvoie 404. Elle reste donc disponible en test, ce qui permet de s'en
 * servir comme test de fumée : la page instancie tous les composants, dans
 * tous leurs états.
 */
final class StyleguideController extends AbstractController
{
    #[Route(
        path: '/_styleguide',
        name: 'app_styleguide',
        condition: "env('APP_ENV') !== 'prod'",
        methods: ['GET'],
    )]
    public function index(): Response
    {
        return $this->render('styleguide/index.html.twig');
    }
}
