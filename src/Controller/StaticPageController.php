<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les deux pages de texte liées depuis le pied de page.
 *
 * Elles n'ont ni formulaire ni état : un gabarit, et c'est tout. Avec l'accueil, ce
 * sont les seules pages du site qui s'indexent — le tunnel porte un brouillon et
 * `/carte/{code}` appartient à son destinataire.
 */
final class StaticPageController extends AbstractController
{
    #[Route('/a-propos', name: 'app_about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('static/a-propos.html.twig');
    }

    #[Route('/accessibilite', name: 'app_accessibility', methods: ['GET'])]
    public function accessibility(): Response
    {
        return $this->render('static/accessibilite.html.twig');
    }
}
