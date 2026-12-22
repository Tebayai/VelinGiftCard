<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\GiftCardRepository;
use App\Service\CardPdfRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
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

    /**
     * La carte à garder (wireframe P1). Comme la page, elle ne change aucun état :
     * prendre le PDF n'est pas recevoir la carte.
     *
     * Un PDF n'a pas de `<meta name="robots">` : le `noindex` de la page R1 est repris
     * ici en en-tête HTTP.
     */
    #[Route('/carte/{code}/pdf', name: 'app_card_pdf', requirements: ['code' => '[A-Z0-9]{12}'], methods: ['GET'])]
    public function pdf(string $code, GiftCardRepository $giftCards, CardPdfRenderer $renderer): Response
    {
        $card = $giftCards->findOneByCode($code) ?? throw $this->createNotFoundException('Carte introuvable.');

        return new Response($renderer->render($card), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $renderer->filename($card),
            ),
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
