<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\ProjectImage;
use Doctrine\ORM\EntityManagerInterface;

final class AdminOverview
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function statistics(): array
    {
        $projects = $this->em->getRepository(Project::class);

        return [
            'projects' => $projects->count([]),
            'published' => $projects->count(['isPublished' => true]),
            'drafts' => $projects->count(['isPublished' => false]),
            'gallery' => $this->em->getRepository(ProjectImage::class)->count([]),
        ];
    }

    public function covers(): array
    {
        return $this->em->createQueryBuilder()->select('p')->from(Project::class, 'p')
            ->where('p.featuredImage IS NOT NULL')->andWhere("p.featuredImage <> ''")
            ->orderBy('p.displayOrder', 'ASC')->addOrderBy('p.id', 'ASC')
            ->getQuery()->getResult();
    }
}
