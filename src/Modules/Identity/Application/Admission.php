<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\Member;
use App\Modules\Identity\Domain\NotAMember;

/**
 * Lets in the members of one group of the identity provider, and nobody else.
 */
final readonly class Admission
{
    /**
     * @throws \InvalidArgumentException when no group is configured: an empty one would let nobody in silently
     */
    public function __construct(private string $group)
    {
        if ('' === \trim($group)) {
            throw new \InvalidArgumentException('The group allowed to sign in is not configured (OIDC_ALLOWED_GROUP)');
        }
    }

    /**
     * @throws NotAMember
     */
    public function admit(Member $member): Member
    {
        return $member->belongsTo($this->group)
            ? $member
            : throw new NotAMember($this->group);
    }
}
