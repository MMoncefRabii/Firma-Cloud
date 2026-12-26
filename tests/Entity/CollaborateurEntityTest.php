<?php

namespace App\Tests\Entity;

use App\Entity\Collaborateur;
use App\Entity\Investment;
use App\Entity\Project;
use PHPUnit\Framework\TestCase;

final class CollaborateurEntityTest extends TestCase
{
    public function testCreatedAtIsInitializedOnlyOnce(): void
    {
        $collaborateur = new Collaborateur();

        self::assertTrue($collaborateur->isActive());
        self::assertNull($collaborateur->getCreatedAt());

        $collaborateur->initializeCreatedAt();
        $createdAt = $collaborateur->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);

        $collaborateur->initializeCreatedAt();
        self::assertSame($createdAt, $collaborateur->getCreatedAt());
    }

    public function testProjectAndInvestmentAssociationsStaySynchronized(): void
    {
        $collaborateur = new Collaborateur();
        $project = new Project();
        $investment = new Investment();

        $collaborateur->addProject($project);
        $collaborateur->addInvestment($investment);

        self::assertTrue($project->getCollaborateurs()->contains($collaborateur));
        self::assertTrue($investment->getCollaborateurs()->contains($collaborateur));

        $collaborateur->removeProject($project);
        $collaborateur->removeInvestment($investment);

        self::assertFalse($project->getCollaborateurs()->contains($collaborateur));
        self::assertFalse($investment->getCollaborateurs()->contains($collaborateur));
    }
}
