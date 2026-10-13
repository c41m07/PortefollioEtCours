<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    public function findPublished(): array
    {
        return $this->createQueryBuilder('p')->addSelect('c', 't')
            ->leftJoin('p.category', 'c')->leftJoin('p.technologies', 't')
            ->andWhere('p.isPublished = true')->andWhere('p.demoUrl IS NOT NULL')->andWhere("p.demoUrl <> ''")->orderBy('p.displayOrder', 'ASC')
            ->addOrderBy('p.id', 'ASC')->getQuery()->getResult();
    }
}
