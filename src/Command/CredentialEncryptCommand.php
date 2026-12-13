<?php

namespace Wexample\SymfonyWallet\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\SymfonySecurity\Service\SecretCipher;

/**
 * The credentials' parameter values still clear in the base, encrypted with
 * the key set (SECRET_ENCRYPTION_KEY): what was saved before the key, or
 * before values were kept encrypted. One already encrypted is left as it
 * is; run again, nothing changes. No key, nothing is done. The table is the
 * app's parameter entity, read from the mapping of its credential class.
 */
#[AsCommand(
    name: 'wallet:credential:encrypt',
    description: 'Encrypt the credentials\' parameter values still clear in the base, with the key set',
)]
final class CredentialEncryptCommand extends Command
{
    /**
     * @param class-string|null $credentialClass
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SecretCipher $cipher,
        private readonly ?string $credentialClass,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count what would be encrypted, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (! $this->cipher->isEnabled()) {
            $io->error('No secret encryption key is set (SECRET_ENCRYPTION_KEY): nothing can be encrypted.');

            return Command::FAILURE;
        }

        if (null === $this->credentialClass) {
            $io->error('No credential class is set (wexample_symfony_wallet.credential_class).');

            return Command::FAILURE;
        }

        // The parameter entity the credential class maps (getCredentialParameters()).
        $parameterMetadata = $this->entityManager->getClassMetadata(
            $this->entityManager->getClassMetadata($this->credentialClass)->getAssociationTargetClass('credentialParameters')
        );
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $table = $parameterMetadata->getTableName();
        $id = $platform->quoteSingleIdentifier($parameterMetadata->getSingleIdentifierColumnName());
        $value = $platform->quoteSingleIdentifier($parameterMetadata->getColumnName('value'));

        $clear = $connection->fetchAllKeyValue(
            "SELECT $id, $value FROM $table WHERE $value IS NOT NULL AND $value <> '' AND $value NOT LIKE :prefix",
            ['prefix' => SecretCipher::PREFIX.'%'],
        );

        if ($input->getOption('dry-run')) {
            $io->success(sprintf('%d value(s) would be encrypted.', count($clear)));

            return Command::SUCCESS;
        }

        $connection->transactional(function () use ($connection, $clear, $table, $id, $value): void {
            foreach ($clear as $rowId => $clearValue) {
                $connection->executeStatement("UPDATE $table SET $value = :value WHERE $id = :id", ['value' => $this->cipher->encrypt((string) $clearValue), 'id' => $rowId]);
            }
        });

        $io->success(sprintf('%d value(s) encrypted.', count($clear)));

        return Command::SUCCESS;
    }
}
