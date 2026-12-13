<?php

namespace Wexample\SymfonyWallet\Traits;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;

/**
 * The owner of a credential (OwnedCredentialInterface), on `owner_id`: the
 * account the app's `resolve_target_entities` gives UserEntityInterface.
 * Owned, a credential is no longer the platform's (isInternal): the
 * administrators' pages leave it out, its owner's list it.
 */
trait OwnedCredentialTrait
{
    #[ORM\ManyToOne(targetEntity: UserEntityInterface::class)]
    #[ORM\JoinColumn(name: 'owner_id', nullable: true, onDelete: 'CASCADE')]
    private ?UserEntityInterface $owner = null;

    public function getOwner(): ?UserEntityInterface
    {
        return $this->owner;
    }

    public function setOwner(?UserEntityInterface $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    /** The platform's: no account holds it. */
    public function isInternal(): bool
    {
        return null === $this->owner;
    }

    public static function internalCondition(string $alias): ?string
    {
        return $alias.'.owner IS NULL';
    }
}
