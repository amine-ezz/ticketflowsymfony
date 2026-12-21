<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // empty_data '' : un champ vide arrive en '' (et non null) dans les setters typés string,
        // puis la contrainte NotBlank de l'entité affiche un message propre.
        $builder
            ->add('prenom', TextType::class, ['label' => 'form.prenom', 'empty_data' => ''])
            ->add('nom', TextType::class, ['label' => 'form.nom', 'empty_data' => ''])
            ->add('email', EmailType::class, ['label' => 'form.email', 'empty_data' => ''])
            // Pas de champ « roles » : impossible de s'attribuer ROLE_ADMIN ou ROLE_AGENT.
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false, // n'existe pas dans l'entité : on le hache dans le contrôleur
                'invalid_message' => 'password.mismatch',
                'first_options' => [
                    'label' => 'form.password',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'form.password_confirm',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'constraints' => [
                    new NotBlank(),
                    new Length(min: 8, max: 4096),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}