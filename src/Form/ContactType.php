<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Votre nom', 'attr' => ['autocomplete' => 'name'], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 100)]])
            ->add('email', EmailType::class, ['label' => 'Votre adresse e-mail', 'attr' => ['autocomplete' => 'email'], 'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)]])
            ->add('message', TextareaType::class, ['label' => 'Votre message', 'attr' => ['rows' => 5], 'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 20, max: 5000)]])
            ->add('website', TextType::class, ['required' => false, 'label' => 'Laisser ce champ vide', 'attr' => ['tabindex' => '-1', 'autocomplete' => 'off'], 'row_attr' => ['class' => 'honeypot'], 'constraints' => [new Assert\Blank()]])
            ->add('consent', CheckboxType::class, ['label' => 'J’accepte que ces informations soient utilisées pour répondre à ma demande.', 'constraints' => [new Assert\IsTrue()]])
            ->add('send', SubmitType::class, ['label' => 'Envoyer mon message ↗', 'attr' => ['class' => 'btn-primary']]);
    }
}
