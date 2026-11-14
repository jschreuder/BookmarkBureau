<?php declare(strict_types=1);

namespace jschreuder\BookmarkBureau\InputSpec;

use InvalidArgumentException;
use jschreuder\BookmarkBureau\Util\Filter;
use jschreuder\Middle\Exception\ValidationFailedException;
use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\ValidatorBuilder as Validator;

final class LoginInputSpec implements InputSpecInterface
{
    private const array FIELDS = [
        "email",
        "password",
        "remember_me",
        "totp_code",
    ];

    #[\Override]
    public function getAvailableFields(): array
    {
        return self::FIELDS;
    }

    /** @return array{email: string, password: string, remember_me: bool, totp_code: ?string} */
    #[\Override]
    public function filter(array $rawData, ?array $fields = null): array
    {
        $filtered = [];
        $fields ??= $this->getAvailableFields();

        foreach ($fields as $field) {
            $filtered[$field] = match ($field) {
                "email" => Filter::start($rawData, "email", "")
                    ->string(allowNull: false)
                    ->trim()
                    ->lowercase()
                    ->done(),
                "password" => Filter::start($rawData, "password", "")
                    ->string(allowNull: false)
                    ->done(),
                "remember_me" => Filter::start($rawData, "remember_me", false)
                    ->bool()
                    ->done(),
                "totp_code" => Filter::start($rawData, "totp_code", "")
                    ->string(allowNull: true)
                    ->trim()
                    ->done(),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        /** @var array{email: string, password: string, remember_me: bool, totp_code: ?string} */
        return $filtered;
    }

    /** @param array{email: string, password: string, remember_me: bool, totp_code: ?string} $data */
    #[\Override]
    public function validate(array $data, ?array $fields = null): void
    {
        $validator = Validator::arrayType();
        $fields ??= $this->getAvailableFields();
        foreach ($fields as $field) {
            match ($field) {
                "email" => $validator = $validator->key("email", Validator::email()),
                "password" => $validator = $validator->key(
                    "password",
                    Validator::stringType()->notBlank(),
                ),
                "remember_me" => $validator = $validator->key(
                    "remember_me",
                    Validator::undefOr(Validator::boolType()),
                ),
                "totp_code" => $validator = $validator->key(
                    "totp_code",
                    Validator::undefOr(
                        Validator::stringType()->length(Validator::equals(6))->digit(),
                    ),
                ),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        try {
            $validator->assert($data);
        } catch (ValidationException $exception) {
            throw new ValidationFailedException($exception->getMessages());
        }
    }
}
