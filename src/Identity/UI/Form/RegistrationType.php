<?php

namespace App\Identity\UI\Form;

use App\Identity\Domain\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** US-01 / R-03 : nom, prénom, e-mail, adresse et mot de passe obligatoires. */
class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $required = new Assert\NotBlank(message: 'Ce champ est obligatoire.');
        $builder
            ->add('lastName', TextType::class, ['empty_data' => '', 'label' => 'Nom', 'constraints' => [$required]])
            ->add('firstName', TextType::class, ['empty_data' => '', 'label' => 'Prénom', 'constraints' => [$required]])
            ->add('email', EmailType::class, ['empty_data' => '', 
                'label' => 'E-mail',
                'constraints' => [$required, new Assert\Email(message: "Cet e-mail n'est pas valide.")],
            ])
            ->add('address', TextType::class, ['empty_data' => '', 
                'label' => 'Adresse de livraison',
                'constraints' => [$required],
                'attr' => ['placeholder' => '12 rue de la Guillotière, 69007 Lyon'],
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'constraints' => [$required, new Assert\Length(min: 6, minMessage: '6 caractères minimum.')],
                'attr' => ['autocomplete' => 'new-password'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}
