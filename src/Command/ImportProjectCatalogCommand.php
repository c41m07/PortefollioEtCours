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
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Yaml\Yaml;

#[AsCommand(name: 'app:import-project-catalog', description: 'Add the documented application catalogue without overwriting administrator edits.')]
final class ImportProjectCatalogCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private SluggerInterface $slugger, private ValidatorInterface $validator, #[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $data = Yaml::parseFile($this->projectDir.'/config/project-catalog.yaml');
        $categories = $technologies = [];
        $count = 0;
        $this->em->getConnection()->beginTransaction();
        try {
            foreach ($data['projects'] as $order => $row) {
                if ($this->em->getRepository(Project::class)->findOneBy(['slug' => $row['slug']])) {
                    continue;
                }
                $categorySlug = $row['category']['slug'];
                if (!isset($categories[$categorySlug])) {
                    $category = $this->em->getRepository(Category::class)->findOneBy(['slug' => $categorySlug]) ?? (new Category())->setName($row['category']['name'])->setSlug($categorySlug);
                    $categories[$categorySlug] = $category;
                    $this->em->persist($category);
                }
                $project = (new Project())->setCategory($categories[$categorySlug])->setDemoUrl($row['url'])->setFeaturedImage($row['image'])
                    ->setIsPublished(true)->setIsFeatured($row['featured'])->setDisplayOrder($order);
                foreach (['title', 'slug', 'summary', 'description', 'context', 'objectives', 'features', 'architecture', 'challenges', 'solutions', 'skills'] as $field) {
                    $project->{'set'.ucfirst($field)}($row[$field]);
                }
                foreach ($row['technologies'] as $name) {
                    $slug = $this->slugger->slug($name)->lower()->toString();
                    if (!isset($technologies[$slug])) {
                        $technology = $this->em->getRepository(Technology::class)->findOneBy(['slug' => $slug]) ?? (new Technology())->setName($name)->setSlug($slug)->setCategory('Développement');
                        $technologies[$slug] = $technology;
                        $this->em->persist($technology);
                    }
                    $project->addTechnology($technologies[$slug]);
                }
                $errors = $this->validator->validate($project);
                if (count($errors)) {
                    throw new \RuntimeException((string) $errors);
                }
                if (!is_file($this->projectDir.'/public'.$row['image'])) {
                    throw new \RuntimeException('Project screenshot missing: '.$row['slug']);
                }
                $this->em->persist($project);
                ++$count;
            }
            $this->em->flush();
            $this->em->getConnection()->commit();
        } catch (\Throwable $exception) {
            $this->em->getConnection()->rollBack();
            throw $exception;
        }
        (new SymfonyStyle($input, $output))->success(sprintf('%d projects imported; existing records preserved.', $count));

        return Command::SUCCESS;
    }
}
