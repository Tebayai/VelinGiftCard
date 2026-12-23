<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GiftCard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Étape 2 : le montant, en deux champs pour un seul attribut de la carte.
 *
 * Quatre montants prédéfinis évitent le clavier ; « Autre montant » accepte 10 à 500 €.
 * Les deux champs sont non mappés : un écouteur en déduit `amount`, puis la validation
 * de l'entité s'applique comme pour n'importe quel champ. Si les deux sont remplis,
 * la saisie libre l'emporte : c'est le geste le plus délibéré.
 *
 * @extends AbstractType<GiftCard>
 */
final class AmountStepType extends AbstractType
{
    /** Montant => libellé. Repris tels quels par les pastilles du gabarit. */
    public const array PRESETS = [25 => '25 €', 50 => '50 €', 100 => '100 €', 200 => '200 €'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('preset', ChoiceType::class, [
                'mapped' => false,
                'required' => false,
                'expanded' => true,
                'choices' => array_flip(self::PRESETS),
                'placeholder' => false,
            ])
            ->add('customAmount', IntegerType::class, [
                'mapped' => false,
                'required' => false,
                'invalid_message' => 'Saisissez un montant en euros, sans centimes.',
            ]);

        // Préremplissage quand on revient modifier l'étape.
        $builder->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
            $card = $event->getData();

            if (!$card instanceof GiftCard) {
                return;
            }

            $amount = $card->getAmount();

            if (null === $amount) {
                return;
            }

            $field = \array_key_exists($amount, self::PRESETS) ? 'preset' : 'customAmount';
            $event->getForm()->get($field)->setData($amount);
        });

        // Les enfants sont soumis avant le parent : leurs valeurs sont lisibles ici,
        // avant que la validation (POST_SUBMIT) ne s'exécute sur la carte.
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $form = $event->getForm();
            /** @var GiftCard $card */
            $card = $event->getData();

            // Les deux champs rendent un entier ou null ; la saisie libre l'emporte.
            $amount = $form->get('customAmount')->getData() ?? $form->get('preset')->getData();

            $card->setAmount(\is_int($amount) ? $amount : null);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GiftCard::class,
            'validation_groups' => [GiftCard::STEP_AMOUNT],
            // Les erreurs de `amount` s'affichent sous « Autre montant », dans le même fieldset.
            'error_mapping' => ['amount' => 'customAmount'],
        ]);
    }
}
