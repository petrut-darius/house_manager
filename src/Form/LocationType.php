<?php

namespace App\Form;

use App\Entity\Family;
use App\Entity\Location;
use App\Repository\FamilyRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class LocationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options["user"];
        $isEdit = $options["is_edit"];

        $builder
            ->add('name', TextType::class, [
                "label" => "Enter your locations name.",
                "attr" => [
                    "placeholder" => "Location name.",
                ]
            ])
            ->add('photo', FileType::class, [
                "label" => "Add a photo of the location",
                "mapped" => false,//because there is no file column type in the db, I will get the filename as a string in the controller 
                "required" => !$isEdit,
                "constraints" => [
                    new Assert\File(
                        maxSize: '20480K',
                        extensions: ["pdf", "jpg", "jpeg"],
                        extensionsMessage: "Please upload a valid PDF, JPG, JPEG photo.",
                    ),
                    $isEdit ? null : new Assert\NotBlank(message: "Please upload a photo."),
                ],
            ])
            ->add('family', EntityType::class, [
                "label" => "Your families name",
                'class' => Family::class,
                "choice_label" => "name",
                "query_builder" => function(FamilyRepository $repo) use ($user) {
                    return $repo->createQueryBuilder("f")
                        ->innerJoin("f.users", "u")
                        ->andWhere("u = :user")
                        ->setParameter("user", $user);
                }
            ])
            ->add("save", SubmitType::class, [
                "label" => $options["button_label"],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Location::class,
            "button_label" => "Save",
            "is_edit" => false,
        ]);

        $resolver->setRequired("user");
        $resolver->setAllowedTypes("is_edit", "bool");
    }
}
