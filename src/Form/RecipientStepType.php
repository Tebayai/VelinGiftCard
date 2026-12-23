<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GiftCard;
use App\Enum\Tone;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Étape 3 : destinataire, signature et intention du message.
 *
 * @extends AbstractType<GiftCard>
 */
final class RecipientStepType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('recipientFirstName', TextType::class)
            ->add('recipientEmail', EmailType::class)
            ->add('senderName', TextType::class)
            ->add('tone', EnumType::class, [
                'class' => Tone::class,
                'expanded' => true,
                'choice_label' => static fn (Tone $tone): string => $tone->label(),
                'invalid_message' => 'Choisissez un des trois tons.',
            ])
            ->add('extraDetail', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GiftCard::class,
            'validation_groups' => [GiftCard::STEP_RECIPIENT],
        ]);
    }
}
