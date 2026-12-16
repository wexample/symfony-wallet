<?php

namespace Wexample\SymfonyWallet\Security\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;
use Wexample\SymfonyHelpers\Helper\RoleHelper;
use Wexample\SymfonyWallet\Entity\AbstractCredential;
use Wexample\SymfonyWallet\Interface\OwnedCredentialInterface;

/**
 * Who may set, test or remove a credential (MANAGE): the account holding it
 * (OwnedCredentialInterface) and nobody else; any other — the platform's, or
 * one an application scopes its own way, a project's say — its administrators,
 * as the credentials' pages always asked.
 *
 * @extends Voter<string, AbstractCredential>
 */
final class CredentialVoter extends Voter
{
    public const string MANAGE = 'credential_manage';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute && $subject instanceof AbstractCredential;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if ($subject instanceof OwnedCredentialInterface && null !== $owner = $subject->getOwner()) {
            $user = $token->getUser();

            return $user instanceof UserEntityInterface && $user->getId()->equals($owner->getId());
        }

        return $this->accessDecisionManager->decide($token, [RoleHelper::ROLE_ADMIN]);
    }
}
