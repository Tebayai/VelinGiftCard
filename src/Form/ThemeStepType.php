<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GiftCard;
use App\Enum\Theme;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Étape 1 : le thème. Rendu par le composant ThemeCard.
 *
 * @extends AbstractType<GiftCard>
 */
final class ThemeStepType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('theme', EnumType::class, [
            'class' => Theme::class,
            'expanded' => true,
            'choice_label' => static fn (Theme $theme): string => $theme->label(),
            'invalid_message' => 'Choisissez un des trois thèmes.',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GiftCard::class,
            'validation_groups' => [GiftCard::STEP_THEME],
        ]);
    }
}
