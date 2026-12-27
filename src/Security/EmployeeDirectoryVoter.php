<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Security;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Gives the role of the demo to everyone who opens the page as an HR manager, because the demo has no login.
 *
 * An application needs no such voter: its users have their roles.
 *
 * @extends Voter<string, null>
 */
final class EmployeeDirectoryVoter extends Voter
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'ROLE_DEMO_HR';
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return $this->requestStack->getMainRequest()?->attributes->get('viewer') === 'hr';
    }
}
