<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GiftCard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Étape 4 : le message et le moment de l'envoi.
 *
 * Le statut et la date d'envoi n'ont pas de setter (voir GiftCard::scheduleFor()) :
 * le mode d'envoi, la date et l'heure sont donc des champs non mappés, et un écouteur
 * appelle scheduleFor() ou unschedule() avant la validation.
 *
 * @extends AbstractType<GiftCard>
 */
final class MessageStepType extends AbstractType
{
    public const string SEND_NOW = 'now';
    public const string SEND_LATER = 'later';

    /** Les dates sont saisies à l'heure de Paris, comme l'indique l'aide du champ. */
    public const string INPUT_TIMEZONE = 'Europe/Paris';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('message', TextareaType::class)
            ->add('sendMode', ChoiceType::class, [
                'mapped' => false,
                'expanded' => true,
                'choices' => ['Maintenant' => self::SEND_NOW, 'Programmer' => self::SEND_LATER],
            ])
            ->add('sendDate', DateType::class, [
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'input' => 'string',
                'invalid_message' => 'Saisissez une date complète.',
            ])
            ->add('sendTime', TimeType::class, [
                'mapped' => false,
                'required' => false,
                'widget' => 'single_text',
                'input' => 'string',
                'invalid_message' => 'Saisissez une heure complète.',
            ]);

        $builder->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
            /** @var GiftCard|null $card */
            $card = $event->getData();
            $form = $event->getForm();
            $sendAt = $card?->isScheduled() ? $card->getSendAt() : null;

            if (null === $sendAt) {
                $form->get('sendMode')->setData(self::SEND_NOW);

                return;
            }

            $local = $sendAt->setTimezone(new \DateTimeZone(self::INPUT_TIMEZONE));
            $form->get('sendMode')->setData(self::SEND_LATER);
            $form->get('sendDate')->setData($local->format('Y-m-d'));
            $form->get('sendTime')->setData($local->format('H:i:s'));
        });

        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $form = $event->getForm();
            /** @var GiftCard $card */
            $card = $event->getData();

            if (self::SEND_LATER !== $form->get('sendMode')->getData()) {
                $card->unschedule();

                return;
            }

            // Un champ vide vaut null ou une chaîne vide selon le transformateur :
            // les deux signifient « non renseigné ».
            $date = $form->get('sendDate')->getData();
            $time = $form->get('sendTime')->getData();
            $date = \is_string($date) ? $date : '';
            $time = \is_string($time) ? $time : '';

            if ('' === $date || '' === $time) {
                // Une date ou une heure illisible recevra déjà son propre message
                // (invalid_message), ajouté plus tard par la validation.
                if (null === $form->get('sendDate')->getTransformationFailure()
                    && null === $form->get('sendTime')->getTransformationFailure()) {
                    $form->get('sendDate')->addError(new FormError('Indiquez la date et l\'heure de l\'envoi.'));
                }
                $card->unschedule();

                return;
            }

            // Lu à l'heure de Paris, puis ramené au fuseau du serveur : c'est dans ce
            // fuseau que findDueForSending() compare les dates.
            $sendAt = (new \DateTimeImmutable($date.' '.$time, new \DateTimeZone(self::INPUT_TIMEZONE)))
                ->setTimezone(new \DateTimeZone(date_default_timezone_get()));

            $card->scheduleFor($sendAt);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GiftCard::class,
            'validation_groups' => [GiftCard::STEP_MESSAGE],
            // « La date d'envoi doit être dans le futur » vise sendAt, qui n'est pas un champ.
            'error_mapping' => ['sendAt' => 'sendDate'],
        ]);
    }
}
