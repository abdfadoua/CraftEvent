<?php

namespace App\Form;

use App\Entity\Artisan;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ArtisanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomEntreprise', TextType::class, [
                'label' => 'Nom de l\'atelier / entreprise',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ex: Atelier Poterie & Terre',
                ],
            ])
            ->add('specialite', TextType::class, [
                'label' => 'Spécialité artisanale',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ex: Céramique, Tissage, Calligraphie...',
                ],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Biographie & savoir-faire de l\'atelier',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Présentez votre atelier, vos techniques et votre passion...',
                ],
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo de profil ou de l\'atelier (JPG, PNG, WebP)',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/*',
                ],
                'constraints' => [
                    new File([
                        'maxSize' => '4M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image valide (JPG, PNG ou WebP, max 4 Mo).',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Artisan::class,
        ]);
    }
}