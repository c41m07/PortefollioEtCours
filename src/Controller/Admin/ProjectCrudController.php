<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Project;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Image;

#[IsGranted('ROLE_ADMIN')]
final class ProjectCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Project::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Projet')->setEntityLabelInPlural('Projets')->setDefaultSort(['displayOrder' => 'ASC'])->setEntityPermission('ROLE_ADMIN');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield TextField::new('slug', 'URL (slug)')->setHelp('Minuscules, chiffres et tirets. Exemple : todo-list');
        yield TextareaField::new('summary', 'Résumé');
        yield AssociationField::new('category', 'Catégorie');
        yield AssociationField::new('technologies', 'Technologies')->setRequired(false)->hideOnIndex();
        yield ImageField::new('featuredImage', 'Couverture')->keepReplacedFile()->setBasePath('/')->setUploadDir('public')->setUploadedFileNamePattern('uploads/[uuid].[extension]')
            ->setFileConstraints(new Image(maxSize: '5M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], maxWidth: 6000, maxHeight: 6000))->hideOnIndex();
        foreach (['description' => 'Présentation', 'context' => 'Contexte', 'objectives' => 'Objectifs', 'features' => 'Fonctionnalités', 'architecture' => 'Architecture technique', 'challenges' => 'Difficultés', 'solutions' => 'Solutions', 'skills' => 'Compétences développées'] as $field => $label) {
            yield TextareaField::new($field, $label)->hideOnIndex()->setRequired(false)->setHelp('Texte simple ; les sauts de ligne sont conservés.');
        }
        yield UrlField::new('githubUrl', 'Lien GitHub')->hideOnIndex();
        yield UrlField::new('demoUrl', 'Lien externe du projet')->setRequired(false)->setHelp('Lien principal de la carte. Obligatoire pour publier. HTTPS ou HTTP pour vos projets locaux (ex. http://orvion.localhost).');
        yield BooleanField::new('isPublished', 'Publié');
        yield BooleanField::new('isFeatured', 'À la une');
        yield IntegerField::new('displayOrder', 'Ordre');
        yield DateTimeField::new('createdAt', 'Créé le')->hideOnForm()->hideOnIndex();
        yield DateTimeField::new('updatedAt', 'Modifié le')->hideOnForm()->hideOnIndex();
    }
}
