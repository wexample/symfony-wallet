## The types

```yaml
# config/packages/wexample_symfony_wallet.yaml
wexample_symfony_wallet:
    credential_class: App\Entity\Credential
    types:
        postgres:
            label: PostgreSQL
            icon: ph:bold/database
            parameters:
                - { name: host }
                - { name: port, default: '5432' }
                - { name: user }
                - { name: password, secret: true, required: false }
```

A parameter is required unless it says `required: false`; one with a `default` is never missing. `CredentialTypeRegistry` gives each type as php-wallet's `CredentialType`, its label and its icon:

```php
$registry->get('postgres')?->parameters;  // array<string, CredentialParameter>
$registry->isSecret('postgres', 'password');
$registry->getLabel('postgres');           // PostgreSQL
$registry->getIcon('postgres');            // ph:bold/database
```

## The entities

```php
#[ORM\Entity]
class Credential extends AbstractCredential
{
    #[ORM\OneToMany(targetEntity: CredentialParameter::class, mappedBy: 'credential', cascade: ['persist'], orphanRemoval: true)]
    private Collection $credentialParameters;

    // getCredentialParameters(), addCredentialParameter(), removeCredentialParameter()
    protected function createCredentialParameter(): CredentialParameter
    {
        return new CredentialParameter();
    }
}

#[ORM\Entity]
class CredentialParameter extends AbstractCredentialParameter
{
    #[ORM\ManyToOne(inversedBy: 'credentialParameters')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Credential $credential = null;
}
```

`AbstractCredential` maps the title, the type, the date of creation and the outcome of the last test (`checkStatus`, `checkMessage`, `checkedAt`); `setParameterValue()` adds, sets or removes a parameter, `markCheckPending()` and `forgetCheck()` move the test along.

## The wallet

```php
$wallet = $walletFactory->create();   // php-wallet's Wallet, of every row
$wallet->get((string) $credential->getId())->get('host');
```

Each credential is named by its id and checked against its type when added: a row missing a required parameter fails the wallet.

## What the app tells the bundle

What names a credential is the app's to say: each `CredentialUsageCounterInterface` it implements is summed by `CredentialUsageService`, and a credential named somewhere is not removed.

```php
final readonly class StorageCredentialUsageCounter implements CredentialUsageCounterInterface
{
    public function countUsages(array $credentials): array { /* id => count */ }
}
```

Who opens the connection is the app's too: `CredentialCheckService::ask()` marks the credential pending, saves it and dispatches `CredentialCheckAskedEvent`; the app's listener tests it — or sends it to a worker that does — and writes the outcome (`checkStatus`, `checkMessage`, `checkedAt`). `getOutcome()` reads it back.

`CredentialPresenter` gives a credential in the api's shape of an entity, a secret's value never in it; the JS entity and repository are in `@wexample/symfony-wallet`.

`CredentialTypeRegistry::getChoices()` gives each type as a screen offers it — `value`, `label`, `icon` —, for the menu adding a credential or a list's filter.

## A credential an account holds

A credential is the platform's by default: set by its administrators, on `/credentials/` (symfony-wallet-ds). An application whose accounts keep their own — a mailbox's password — has its entity implement `OwnedCredentialInterface`, mapped by `OwnedCredentialTrait`:

```php
#[ORM\Entity]
class Credential extends AbstractCredential implements OwnedCredentialInterface
{
    use OwnedCredentialTrait;
    // …
}
```

The trait maps `owner_id` to `UserEntityInterface`, which the app resolves to its account class (`doctrine.orm.resolve_target_entities`), and removes the credential with its account. It overrides `isInternal()` and `internalCondition()`: an owned credential is no longer the platform's, so the administrators' pages leave it out, and the account's own list it.

An application scoping its credentials another way — by project, say — overrides those two methods itself, as before.

## Who may manage one

`CredentialVoter::MANAGE`, on a credential: the account holding it, and nobody else — not an administrator; any other credential, `ROLE_ADMIN`.

```php
$this->denyAccessUnlessGranted(CredentialVoter::MANAGE, $credential);
```

## Encrypting what is still clear

The values are written encrypted once `SECRET_ENCRYPTION_KEY` is set (symfony-security); those saved before stay clear until saved again. One command encrypts them all at once, and changes nothing when run again:

```bash
bin/console wallet:credential:encrypt --dry-run   # how many
bin/console wallet:credential:encrypt
```

It reads the parameter table from the mapping of `credential_class`.
