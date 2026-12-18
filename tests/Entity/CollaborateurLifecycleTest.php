<?php

namespace App\Tests\Entity;

use App\Entity\Collaborateur;
use App\Entity\Investment;
use App\Entity\Project;
use PHPUnit\Framework\TestCase;

final class CollaborateurLifecycleTest extends TestCase
{
    public function testCreatedAtIsInitializedAndCollaboratorIsActiveByDefault(): void
    {
        $collaborateur = new Collaborateur();

        self::assertNull($collaborateur->getCreatedAt());
        self::assertTrue($collaborateur->isActive());

        $collaborateur->initializeCreatedAt();

        self::assertInstanceOf(\DateTimeImmutable::class, $collaborateur->getCreatedAt());
    }

    public function testProjectAndInvestmentAssociationsStaySynchronized(): void
    {
        $collaborateur = new Collaborateur();
        $project = new Project();
        $investment = new Investment();

        $project->addCollaborateur($collaborateur);
        $investment->addCollaborateur($collaborateur);

        self::assertTrue($project->getCollaborateurs()->contains($collaborateur));
        self::assertTrue($collaborateur->getProjects()->contains($project));
        self::assertTrue($investment->getCollaborateurs()->contains($collaborateur));
        self::assertTrue($collaborateur->getInvestments()->contains($investment));

        $collaborateur->removeProject($project);
        $collaborateur->removeInvestment($investment);

        self::assertFalse($project->getCollaborateurs()->contains($collaborateur));
        self::assertFalse($investment->getCollaborateurs()->contains($collaborateur));
    }
}
