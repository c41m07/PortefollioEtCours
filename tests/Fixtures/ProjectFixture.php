<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Entity\Category;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectFixture
{
    public static function load(EntityManagerInterface $em): void
    {
        $frontend = (new Category())->setName('Front-end')->setSlug('front-end');
        $javascript = (new Category())->setName('JavaScript')->setSlug('javascript');
        $em->persist($frontend);
        $em->persist($javascript);
        foreach (['test-alpha', 'test-beta', 'test-gamma'] as $order => $slug) {
            $project = (new Project())->setTitle(ucwords(str_replace('-', ' ', $slug)))->setSlug($slug)
                ->setSummary('Synthetic project used only inside isolated test transactions.')
                ->setDescription('Test case description.')->setArchitecture('Test architecture.')
                ->setCategory(0 === $order ? $javascript : $frontend)->setDisplayOrder($order)
                ->setDemoUrl(0 === $order ? 'http://external-project.localhost' : 'https://example.test/'.$slug)->setIsPublished(true);
            $em->persist($project);
        }
        $em->flush();
    }
}
