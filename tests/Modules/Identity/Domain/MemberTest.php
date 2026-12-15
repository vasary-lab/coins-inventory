<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Domain;

use App\Modules\Identity\Domain\Member;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MemberTest extends TestCase
{
    #[Test]
    public function knowsItsGroups(): void
    {
        $member = new Member(subject: 'a1', email: 'a@example.test', name: 'A', groups: ['coins-inventory', 'staff']);

        self::assertTrue($member->belongsTo('coins-inventory'));
        self::assertFalse($member->belongsTo('Coins-Inventory'));
        self::assertFalse($member->belongsTo('admins'));
    }

    #[Test]
    public function hasASubject(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Member(subject: ' ', email: '', name: '', groups: []);
    }
}
