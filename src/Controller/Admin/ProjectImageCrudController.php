<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ProjectImage;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Image;

#[IsGranted('ROLE_ADMIN')]
final class ProjectImageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ProjectImage::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('project', 'Projet');
        yield ImageField::new('imagePath', 'Image')->keepReplacedFile()->setBasePath('/')->setUploadDir('public')->setUploadedFileNamePattern('uploads/[uuid].[extension]')
            ->setFileConstraints(new Image(maxSize: '5M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], maxWidth: 6000, maxHeight: 6000));
        yield TextField::new('altText', 'Texte alternatif');
        yield IntegerField::new('displayOrder', 'Ordre');
    }
}
