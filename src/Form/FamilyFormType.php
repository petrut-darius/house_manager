<?php

namespace App\Form;

use App\Entity\Family;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class FamilyFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                "label" => "Enter your families name.",
                "attr" => [
                    "placehoder" => "Family Name",
                ],/*
                "constraints" => [
                    new NotBlank([], "Every family should have a name."),
                ]*/
            ])
            /*->add('users', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
                'multiple' => true,
            ])*/
            ->add("save", SubmitType::class, [
                "label" => $options["button_label"],
                //"validate" => false
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Family::class,
            "button_label" => "Save"
        ]);
    }
}
