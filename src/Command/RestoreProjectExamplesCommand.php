<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Category;
use App\Entity\Project;
use App\Entity\ProjectImage;
use App\Entity\Technology;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:restore-project-examples', description: 'Restore an archived example catalogue as drafts, without overwriting content.')]
final class RestoreProjectExamplesCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, #[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('archive', InputArgument::REQUIRED, 'Local archive directory containing projects.json and files/.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $archive = realpath($input->getArgument('archive'));
        if (!$archive || !is_file($archive.'/projects.json')) {
            throw new \RuntimeException('Archive not found.');
        }
        $data = json_decode(file_get_contents($archive.'/projects.json'), true, flags: JSON_THROW_ON_ERROR);
        if (1 !== ($data['version'] ?? null)) {
            throw new \RuntimeException('Unsupported archive version.');
        }
        $this->em->getConnection()->beginTransaction();
        try {
            $categories = $technologies = [];
            foreach ($data['categories'] as $row) {
                $category = $this->em->getRepository(Category::class)->findOneBy(['slug' => $row['slug']]) ?? (new Category())->setName($row['name'])->setSlug($row['slug']);
                $categories[$row['id']] = $category;
                $this->em->persist($category);
            }
            foreach ($data['technologies'] as $row) {
                $technology = $this->em->getRepository(Technology::class)->findOneBy(['slug' => $row['slug']]) ?? (new Technology())->setName($row['name'])->setSlug($row['slug'])->setIcon($row['icon'])->setCategory($row['category']);
                $technologies[$row['id']] = $technology;
                $this->em->persist($technology);
            }
            $count = 0;
            foreach ($data['projects'] as $row) {
                if ($this->em->getRepository(Project::class)->findOneBy(['slug' => $row['slug']])) {
                    continue;
                }
                $project = (new Project())->setCategory($categories[$row['category_id']])->setIsPublished(false)->setIsFeatured((bool) $row['is_featured'])->setDisplayOrder((int) $row['display_order']);
                foreach (['title', 'slug', 'summary', 'description', 'context', 'objectives', 'features', 'architecture', 'challenges', 'solutions', 'skills'] as $field) {
                    $project->{'set'.ucfirst($field)}($row[$field]);
                }
                $project->setGithubUrl($row['github_url'])->setDemoUrl($row['demo_url']);
                $project->setFeaturedImage($this->restoreImage($archive, $row['featured_image']));
                foreach ($data['project_technology'] as $relation) {
                    if ((int) $relation['project_id'] === (int) $row['id']) {
                        $project->addTechnology($technologies[$relation['technology_id']]);
                    }
                }
                foreach ($data['project_images'] as $image) {
                    if ((int) $image['project_id'] === (int) $row['id']) {
                        $project->addImage((new ProjectImage())->setImagePath($this->restoreImage($archive, $image['image_path']))->setAltText($image['alt_text'])->setDisplayOrder((int) $image['display_order']));
                    }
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
        (new SymfonyStyle($input, $output))->success(sprintf('%d draft projects restored. Existing content preserved.', $count));

        return Command::SUCCESS;
    }

    private function restoreImage(string $archive, ?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (!preg_match('~^/?(?:images|uploads)/[a-zA-Z0-9_-]+\.(?:webp|png|jpe?g)$~i', $path)) {
            throw new \RuntimeException('Unsafe media path in archive.');
        }
        $relative = 'public/'.ltrim($path, '/');
        $source = $archive.'/files/'.$relative;
        $target = $this->projectDir.'/'.$relative;
        if (!is_file($source)) {
            throw new \RuntimeException('Archived image missing.');
        }
        if (is_file($target)) {
            if (hash_file('sha256', $source) !== hash_file('sha256', $target)) {
                throw new \RuntimeException('Existing media differs; refusing to overwrite.');
            }
        } else {
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }
            $input = fopen($source, 'rb');
            $output = fopen($target, 'xb');
            if (!$input || !$output) {
                throw new \RuntimeException('Unable to restore media safely.');
            }
            stream_copy_to_stream($input, $output);
            fclose($input);
            fclose($output);
        }

        return '/'.ltrim($path, '/');
    }
}
