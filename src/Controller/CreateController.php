<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\GiftCard;
use App\Enum\TunnelStep;
use App\Form\AmountStepType;
use App\Form\MessageStepType;
use App\Form\RecipientStepType;
use App\Form\ThemeStepType;
use App\Repository\GiftCardRepository;
use App\Service\CardCreator;
use App\Service\CardDraft;
use App\Service\CardSender;
use App\Service\MessageGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

/**
 * Le tunnel de création : une URL par étape, une carte en session jusqu'à la fin.
 *
 * Tout fonctionne sans JavaScript : chaque étape est un formulaire classique, suivi
 * d'une redirection. Stimulus n'ajoute que le confort (aperçu en direct, défilement).
 */
#[Route('/creer')]
final class CreateController extends AbstractController
{
    /** Les boutons de soumission secondaires de la dernière étape (wireframe S4). */
    public const string ACTION_PARAM = 'action';
    public const string ACTION_PDF = 'pdf';
    public const string ACTION_REGENERATE = 'regenerate';

    public function __construct(private readonly CardDraft $draft)
    {
    }

    #[Route('', name: 'app_create', methods: ['GET'])]
    public function start(): Response
    {
        return $this->redirectToStep($this->draft->firstIncompleteStep() ?? TunnelStep::Message);
    }

    #[Route(
        '/{step}',
        name: 'app_create_step',
        requirements: ['step' => new EnumRequirement(TunnelStep::class)],
        methods: ['GET', 'POST'],
    )]
    public function step(
        TunnelStep $step,
        Request $request,
        MessageGenerator $messages,
        CardCreator $creator,
        CardSender $sender,
    ): Response {
        // On peut revenir sur une étape terminée, pas en sauter une par l'URL.
        if (!$this->draft->isReachable($step)) {
            return $this->redirectToStep($this->draft->firstIncompleteStep() ?? TunnelStep::Theme);
        }

        $completed = $this->draft->completedSteps();
        $card = $this->draft->card();

        // Le message est écrit à l'arrivée sur l'étape, jamais pendant une soumission
        // (décision D13) : un seul point d'appel, et recharger la page ne rappelle rien,
        // puisque le texte est aussitôt enregistré dans le brouillon.
        $generated = null;

        if (TunnelStep::Message === $step && null === $card->getMessage() && null !== $card->getTone()) {
            $generated = $messages->for($card);
            $card->setMessage($generated->text);
            $this->draft->save($card);
        }

        $form = $this->createForm($this->formTypeFor($step), $card);
        $form->handleRequest($request);

        // « Régénérer le message » n'écrit rien lui-même : il efface et redirige, et
        // c'est la règle ci-dessus qui rejoue, une fois. Les autres choix déjà saisis
        // (mode d'envoi, date) viennent d'être liés au brouillon, ils sont conservés.
        if ($form->isSubmitted() && self::ACTION_REGENERATE === $request->request->get(self::ACTION_PARAM)) {
            if ($this->draft->canRegenerate()) {
                $this->draft->countRegeneration();
                $card->setMessage(null);
            }

            $this->draft->save($card);

            return $this->redirectToStep($step);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            if ($step->isLast()) {
                $created = $creator->create($card);

                // « Programmer » a déjà posé la date à la soumission du formulaire ;
                // « Maintenant » laisse la carte sans envoi demandé, c'est ici qu'il part.
                //
                // Sauf si l'utilisateur a cliqué « Télécharger le PDF » (décision D10) :
                // il repart alors avec sa carte sans l'envoyer, et elle reste `draft`.
                // Une date déjà saisie n'est pas perdue pour autant : elle a été posée à
                // la validation, la carte reste programmée et partira.
                $wantsPdf = self::ACTION_PDF === $request->request->get(self::ACTION_PARAM);

                if (!$wantsPdf && !$created->isScheduled()) {
                    $sender->sendNow($created);
                }

                return $this->redirectToRoute('app_create_confirmation', ['code' => $created->getCode()], Response::HTTP_SEE_OTHER);
            }

            $this->draft->save($card);

            // Après une modification, on reprend là où on s'était arrêté.
            return $this->redirectToStep($this->draft->firstIncompleteStep() ?? TunnelStep::Message);
        }

        // Un formulaire soumis et invalide passé à render() donne une réponse 422,
        // ce qu'attend Turbo pour afficher les erreurs.
        return $this->render('create/step.html.twig', [
            'step' => $step,
            'form' => $form,
            'card' => $card,
            'generated' => $generated,
            'canRegenerate' => $this->draft->canRegenerate(),
            'summaries' => $this->summaries($completed, $this->draft->card()),
        ]);
    }

    #[Route('/confirmation/{code}', name: 'app_create_confirmation', requirements: ['code' => '[A-Z0-9]{12}'], methods: ['GET'])]
    public function confirmation(string $code, GiftCardRepository $giftCards): Response
    {
        $card = $giftCards->findOneByCode($code) ?? throw $this->createNotFoundException('Carte introuvable.');

        return $this->render('create/confirmation.html.twig', ['card' => $card]);
    }

    private function redirectToStep(TunnelStep $step): Response
    {
        return $this->redirectToRoute('app_create_step', ['step' => $step->value], Response::HTTP_SEE_OTHER);
    }

    /** @return class-string<\Symfony\Component\Form\FormTypeInterface<GiftCard>> */
    private function formTypeFor(TunnelStep $step): string
    {
        return match ($step) {
            TunnelStep::Theme => ThemeStepType::class,
            TunnelStep::Amount => AmountStepType::class,
            TunnelStep::Recipient => RecipientStepType::class,
            TunnelStep::Message => MessageStepType::class,
        };
    }

    /**
     * Le texte des lignes repliées du stepper (« Thème · Classique »), étape par étape.
     * Lu sur le brouillon enregistré, pas sur la saisie en cours, qui peut être invalide.
     *
     * @param list<TunnelStep> $completed
     *
     * @return array<string, string>
     */
    private function summaries(array $completed, GiftCard $saved): array
    {
        $summaries = [];
        foreach ($completed as $done) {
            $summaries[$done->value] = match ($done) {
                TunnelStep::Theme => (string) $saved->getTheme()?->label(),
                TunnelStep::Amount => $saved->getAmount().' €',
                TunnelStep::Recipient => (string) $saved->getRecipientFirstName(),
                TunnelStep::Message => 'Prêt',
            };
        }

        return $summaries;
    }
}
