<?php

namespace App\Tests\Entity;

use App\Entity\Collaborateur;
use App\Entity\Investment;
use PHPUnit\Framework\TestCase;

final class InvestmentEntityTest extends TestCase
{
    public function testCreatedAtIsInitializedOnlyOnce(): void
    {
        $investment = new Investment();

        self::assertNull($investment->getCreatedAt());
        $investment->initializeCreatedAt();
        $createdAt = $investment->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);

        $investment->initializeCreatedAt();
        self::assertSame($createdAt, $investment->getCreatedAt());
    }

    public function testCollaboratorAssociationStaysSynchronized(): void
    {
        $investment = new Investment();
        $collaborateur = new Collaborateur();

        $investment->addCollaborateur($collaborateur);
        self::assertTrue($collaborateur->getInvestments()->contains($investment));

        $investment->removeCollaborateur($collaborateur);
        self::assertFalse($collaborateur->getInvestments()->contains($investment));
    }
}
