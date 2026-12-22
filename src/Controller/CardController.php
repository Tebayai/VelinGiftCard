<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\GiftCardRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * La page du destinataire (wireframes R1 et R2). C'est le seul endroit du site
 * atteint par un lien reçu par e-mail, et il est public : on n'y lit que le code,
 * jamais l'id, et on n'y affiche jamais l'adresse du destinataire.
 *
 * La page ne change aucun état : ni `status`, ni date. Consulter sa carte n'est
 * pas la recevoir.
 */
final class CardController extends AbstractController
{
    /** Le paramètre qui ouvre la carte. Absent du lien de l'e-mail : elle arrive fermée. */
    public const string OPEN_PARAM = 'ouverte';

    /**
     * Le format du code est dans la route : un code mal formé part en 404 sans
     * requête en base.
     */
    #[Route('/carte/{code}', name: 'app_card', requirements: ['code' => '[A-Z0-9]{12}'], methods: ['GET'])]
    public function show(string $code, Request $request, GiftCardRepository $giftCards): Response
    {
        $card = $giftCards->findOneByCode($code) ?? throw $this->createNotFoundException('Carte introuvable.');

        return $this->render('card/show.html.twig', [
            'card' => $card,
            'opened' => $request->query->getBoolean(self::OPEN_PARAM),
        ]);
    }
}
