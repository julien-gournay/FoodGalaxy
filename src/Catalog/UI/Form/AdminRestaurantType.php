<?php

namespace App\Catalog\UI\Form;

use App\Catalog\Domain\Restaurant;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** US-03 : l'admin crée le restaurant ET le compte de son restaurateur (R-02). */
class AdminRestaurantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $required = new Assert\NotBlank(message: 'Ce champ est obligatoire.');
        $builder
            ->add('name', TextType::class, ['empty_data' => '', 'label' => 'Nom du restaurant'])
            ->add('address', TextType::class, ['empty_data' => '', 'label' => 'Adresse'])
            ->add('cuisineType', ChoiceType::class, [
                'label' => 'Type de cuisine',
                'choices' => array_combine(array_keys(Restaurant::CUISINES), array_keys(Restaurant::CUISINES)),
            ])
            ->add('minimumOrderCents', MoneyType::class, [
                'label' => 'Minimum de commande',
                'divisor' => 100,
                'currency' => 'EUR',
                'html5' => true,
                'empty_data' => '0',
                'invalid_message' => 'Montant invalide.',
            ])
            ->add('ownerLastName', TextType::class, ['label' => 'Nom du restaurateur', 'mapped' => false, 'constraints' => [$required]])
            ->add('ownerFirstName', TextType::class, ['label' => 'Prénom du restaurateur', 'mapped' => false, 'constraints' => [$required]])
            ->add('ownerEmail', EmailType::class, [
                'label' => 'E-mail du restaurateur (identifiant)',
                'mapped' => false,
                'constraints' => [$required, new Assert\Email(message: "Cet e-mail n'est pas valide.")],
            ])
            ->add('ownerPassword', PasswordType::class, [
                'label' => 'Mot de passe provisoire',
                'mapped' => false,
                'constraints' => [$required, new Assert\Length(min: 6, minMessage: '6 caractères minimum.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Restaurant::class]);
    }
}
