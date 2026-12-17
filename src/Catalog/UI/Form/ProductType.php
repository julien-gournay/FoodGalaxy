<?php

namespace App\Catalog\UI\Form;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

/** US-06 / US-07 */
class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['empty_data' => '', 'label' => 'Nom du produit'])
            ->add('description', TextareaType::class, ['empty_data' => '', 'label' => 'Description', 'attr' => ['rows' => 3]])
            ->add('category', EnumType::class, [
                'class' => ProductCategory::class,
                'placeholder' => 'Choisir une rubrique',
                'invalid_message' => 'Rubrique invalide : Entrées, Plats, Desserts ou Boissons.',
                'label' => 'Rubrique',
                'choice_label' => fn (ProductCategory $c) => $c->emoji() . ' ' . $c->value,
            ])
            ->add('priceCents', MoneyType::class, [
                'label' => 'Prix TTC',
                'divisor' => 100,
                'currency' => 'EUR',
                'html5' => true,
                'empty_data' => '',
                'invalid_message' => 'Prix invalide.',
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo du plat (JPG, PNG ou WebP, 4 Mo max)',
                'mapped' => false,
                'required' => false,
                'constraints' => [new Image(maxSize: '4M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Format accepté : JPG, PNG ou WebP.')],
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ])
            ->add('available', CheckboxType::class, [
                'label' => 'Disponible (décoche en cas de rupture)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Product::class]);
    }
}
