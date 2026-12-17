<?php

namespace App\Catalog\UI\Form;

use App\Catalog\Domain\Restaurant;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

/** US-05 */
class MinimumOrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('minimumOrderCents', MoneyType::class, [
            'label' => 'Minimum de commande',
            'divisor' => 100,
            'currency' => 'EUR',
            'html5' => true,
            'empty_data' => '0',
            'invalid_message' => 'Montant invalide.',
        ])->add('photo', FileType::class, [
            'label' => 'Photo de couverture (JPG, PNG ou WebP, 4 Mo max)',
            'mapped' => false,
            'required' => false,
            'constraints' => [new Image(maxSize: '4M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Format accepté : JPG, PNG ou WebP.')],
            'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Restaurant::class]);
    }
}
