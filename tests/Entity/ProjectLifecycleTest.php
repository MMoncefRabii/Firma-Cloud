<?php

namespace App\Tests\Entity;

use App\Entity\Project;
use PHPUnit\Framework\TestCase;

final class ProjectLifecycleTest extends TestCase
{
    public function testTimestampsAreInitializedAndUpdated(): void
    {
        $project = new Project();

        self::assertNull($project->getCreatedAt());
        self::assertNull($project->getUpdatedAt());

        $project->initializeTimestamps();
        $createdAt = $project->getCreatedAt();

        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertSame($createdAt, $project->getUpdatedAt());

        $project->updateTimestamp();

        self::assertGreaterThanOrEqual($createdAt, $project->getUpdatedAt());
    }
}
