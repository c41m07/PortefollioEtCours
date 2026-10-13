<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Category;
use App\Entity\Project;
use App\Entity\Technology;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import-legacy', description: 'Import documented legacy projects without overwriting existing content.')]
final class ImportLegacyCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $categories = [];
        foreach (['front-end' => 'Front-end', 'javascript' => 'JavaScript'] as $slug => $name) {
            $category = $this->em->getRepository(Category::class)->findOneBy(['slug' => $slug]) ?? (new Category())->setName($name)->setSlug($slug);
            $this->em->persist($category);
            $categories[$slug] = $category;
        }
        $technologies = [];
        foreach (['html' => 'HTML', 'css' => 'CSS', 'javascript' => 'JavaScript', 'bootstrap' => 'Bootstrap', 'photosphere' => 'Photo Sphere Viewer'] as $slug => $name) {
            $technology = $this->em->getRepository(Technology::class)->findOneBy(['slug' => $slug]) ?? (new Technology())->setName($name)->setSlug($slug)->setCategory('Front-end');
            $this->em->persist($technology);
            $technologies[$slug] = $technology;
        }
        $items = [
            ['slug' => 'todo-list', 'title' => 'Todo list', 'category' => 'javascript', 'image' => '/images/todo.webp', 'tech' => ['html', 'css', 'javascript'],
                'summary' => 'Une application JavaScript pour organiser ses tâches, suivre leurs échéances et conserver sa liste dans le navigateur.',
                'context' => 'Projet d’apprentissage présent dans le portfolio historique, consacré aux interactions JavaScript et à la gestion des tâches.',
                'objectives' => 'Créer, terminer et supprimer des tâches. Filtrer la liste selon l’état des tâches et conserver les données entre les visites.',
                'features' => "Ajout et suppression de tâches\nSuivi des échéances avec compte à rebours\nFiltres : toutes, terminées, en cours et en retard\nPersistance locale dans le navigateur",
                'architecture' => 'Interface HTML/CSS et script JavaScript natif. Les tâches sont sérialisées en JSON dans localStorage. Aucune base de données ni API distante.',
                'challenges' => 'Le code historique gère la restauration des tâches, leur état et les échéances. Le retour d’expérience personnel reste à compléter.',
                'solutions' => 'Le script reconstruit les éléments du DOM à partir des données enregistrées et relie les actions aux boutons de chaque tâche.',
                'skills' => 'Manipulation du DOM, événements JavaScript, sérialisation JSON et stockage local.'],
            ['slug' => 'musee-virtuel', 'title' => 'Mon musée · 360°', 'category' => 'front-end', 'image' => '/images/museum.webp', 'tech' => ['html', 'css', 'javascript', 'bootstrap', 'photosphere'],
                'summary' => 'Une expérimentation de visite virtuelle autour d’une photographie panoramique et d’un visualiseur à 360 degrés.',
                'context' => 'Projet de musée virtuel retrouvé dans les fichiers du portfolio. Le visualiseur est intégré à une page HTML dédiée.',
                'objectives' => 'Afficher un panorama navigable dans le navigateur et explorer l’intégration d’une bibliothèque de visualisation.',
                'features' => 'Visualisation panoramique avec Photo Sphere Viewer.',
                'architecture' => 'Page HTML, styles CSS et script d’initialisation du visualiseur. Le prototype utilise des bibliothèques chargées depuis un CDN.',
                'challenges' => 'La compatibilité des dépendances historiques du visualiseur doit être revue avant de republier la démonstration.',
                'solutions' => 'Le prototype original est préservé hors de la racine publique. Sa remise à niveau fera l’objet d’une étape distincte.',
                'skills' => 'Intégration de bibliothèques JavaScript et création d’une interface de visualisation.'],
            ['slug' => 'cv-html-css', 'title' => 'CV en HTML & CSS', 'category' => 'front-end', 'image' => null, 'tech' => ['html', 'css'],
                'summary' => 'Un premier projet de mise en page web : structurer un parcours et donner une hiérarchie claire aux informations.',
                'context' => 'Projet de CV présent dans le portfolio initial. Le document original est conservé dans les sources.',
                'objectives' => 'Mettre en pratique HTML et CSS pour organiser une présentation professionnelle.',
                'features' => 'Sections dédiées au profil, à l’expérience et à la formation.',
                'architecture' => 'Document HTML statique associé à une feuille de style CSS.',
                'challenges' => 'Les coordonnées présentes dans le document et sa capture nécessitent une validation avant toute publication.',
                'solutions' => 'Le document et la capture sont conservés hors de la racine publique. Un emplacement configurable est prévu pour un futur CV validé.',
                'skills' => 'Structure sémantique et mise en page CSS.'],
        ];
        $count = 0;
        foreach ($items as $order => $item) {
            if ($this->em->getRepository(Project::class)->findOneBy(['slug' => $item['slug']])) {
                continue;
            }
            $project = (new Project())->setTitle($item['title'])->setSlug($item['slug'])->setSummary($item['summary'])
                ->setDescription($item['summary'])->setCategory($categories[$item['category']])->setFeaturedImage($item['image'])
                ->setIsPublished(true)->setIsFeatured(0 === $order)->setDisplayOrder($order);
            foreach (['context', 'objectives', 'features', 'architecture', 'challenges', 'solutions', 'skills'] as $field) {
                $project->{'set'.ucfirst($field)}($item[$field]);
            }
            foreach ($item['tech'] as $slug) {
                $project->addTechnology($technologies[$slug]);
            }
            $this->em->persist($project);
            ++$count;
        }
        $this->em->flush();
        (new SymfonyStyle($input, $output))->success(sprintf('%d projects imported; existing records preserved.', $count));

        return Command::SUCCESS;
    }
}
