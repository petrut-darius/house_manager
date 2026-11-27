<?php

namespace App\Form;

use App\Entity\Item;
use App\Entity\Location;
use App\Repository\LocationRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options["user"];

        $builder
            ->add('name')
            ->add('description')
            ->add('location', EntityType::class, [
                "label" => "Your families location name",
                'class' => Location::class,
                'choice_label' => 'name',
                "query_builder" => function(LocationRepository $repo) use ($user) {
                    return $repo->createQueryBuilder("l")
                        ->innerJoin("l.family", "f")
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
            'data_class' => Item::class,
            "button_label" => "Save"
        ]);

        $resolver->setRequired("user");
    }
}
