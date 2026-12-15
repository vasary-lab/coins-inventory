<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Application;

use App\Modules\Identity\Application\Admission;
use App\Modules\Identity\Domain\Member;
use App\Modules\Identity\Domain\NotAMember;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdmissionTest extends TestCase
{
    #[Test]
    public function admitsAMemberOfTheGroup(): void
    {
        $member = new Member(subject: 'a1', email: '', name: 'A', groups: ['coins-inventory']);

        self::assertSame($member, new Admission('coins-inventory')->admit($member));
    }

    #[Test]
    public function refusesEveryoneElse(): void
    {
        $this->expectException(NotAMember::class);

        new Admission('coins-inventory')->admit(new Member(subject: 'a1', email: '', name: 'A', groups: ['staff']));
    }

    #[Test]
    public function needsAGroup(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Admission('');
    }
}
