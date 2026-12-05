<?php

namespace App\Form;

use App\Entity\Artisan;
use App\Entity\Category;
use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom du produit ou du kit'])
            ->add('type', ChoiceType::class, [
                'label' => 'Type d\'article',
                'choices' => [
                    'Matériel événementiel' => 'MATERIEL',
                    'Kit d\'atelier créatif' => 'KIT_ATELIER',
                ],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
            ])
            ->add('artisan', EntityType::class, [
                'class' => Artisan::class,
                'choice_label' => 'nomEntreprise',
                'label' => 'Artisan partenaire (optionnel)',
                'required' => false,
                'placeholder' => 'Aucun artisan spécifique',
            ])
            ->add('prixJournalier', MoneyType::class, ['label' => 'Prix par jour', 'currency' => false])
            ->add('stockTotal', IntegerType::class, ['label' => 'Stock disponible'])
            ->add('imageFile', FileType::class, [
                'label' => 'Photo du produit / kit (JPG, PNG, WebP)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image valide (JPG, PNG ou WebP).',
                    ])
                ],
            ])
            ->add('description', TextareaType::class, ['label' => 'Description détaillée'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}