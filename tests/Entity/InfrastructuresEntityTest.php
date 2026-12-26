<?php

namespace App\Tests\Entity;

use App\Entity\Infrastructures;
use App\Entity\Project;
use PHPUnit\Framework\TestCase;

final class InfrastructuresEntityTest extends TestCase
{
    public function testProjectAssociationSetsAndClearsInfrastructureOnProject(): void
    {
        $infrastructure = new Infrastructures();
        $project = new Project();

        $infrastructure->addProject($project);
        self::assertSame($infrastructure, $project->getInfrastructure());
        self::assertTrue($infrastructure->getProjects()->contains($project));

        $infrastructure->removeProject($project);
        self::assertNull($project->getInfrastructure());
        self::assertFalse($infrastructure->getProjects()->contains($project));
    }
}
