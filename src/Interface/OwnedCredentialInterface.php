<?php

namespace Wexample\SymfonyWallet\Interface;

use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;

/**
 * A credential an account may hold for itself — a mailbox's password, say —:
 * set and used by that account alone, on its own pages, out of the
 * platform's. One without an owner is the platform's, as any credential is.
 * OwnedCredentialTrait maps it.
 */
interface OwnedCredentialInterface
{
    public function getOwner(): ?UserEntityInterface;

    public function setOwner(?UserEntityInterface $owner): static;
}
