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

use F0ska\AutoGridTestBundle\Entity\CustomActionExample;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, CustomActionExample>
 */
final class CustomActionExampleVoter extends Voter
{
    public const string ENABLED = 'custom_action_example.enabled';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ENABLED && $subject instanceof CustomActionExample;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return (bool) $subject->isEnabled();
    }
}
