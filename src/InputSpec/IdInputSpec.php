<?php declare(strict_types=1);

namespace jschreuder\BookmarkBureau\InputSpec;

use InvalidArgumentException;
use jschreuder\BookmarkBureau\Util\Filter;
use jschreuder\Middle\Exception\ValidationFailedException;
use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\ValidatorBuilder as Validator;

/**
 * Generic input spec for operations that only require an ID
 * Useful for delete operations and simple lookups
 */
final class IdInputSpec implements InputSpecInterface
{
    public function __construct(private string $idName = "id") {}

    #[\Override]
    public function getAvailableFields(): array
    {
        return [$this->idName];
    }

    #[\Override]
    public function filter(array $rawData, ?array $fields = null): array
    {
        $filtered = [];
        $fields ??= $this->getAvailableFields();

        foreach ($fields as $field) {
            $filtered[$field] = match ($field) {
                $this->idName => Filter::start($rawData, $this->idName, "")
                    ->string(allowNull: false)
                    ->trim()
                    ->done(),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        assert(
            !empty($filtered),
            "IdInputSpec filter must return non-empty array",
        );
        return $filtered;
    }

    /** @param non-empty-array<string, string> $data */
    #[\Override]
    public function validate(array $data, ?array $fields = null): void
    {
        $validator = Validator::arrayType();
        $fields ??= $this->getAvailableFields();

        foreach ($fields as $field) {
            $validator = match ($field) {
                $this->idName => $validator = $validator->key(
                    $this->idName,
                    Validator::notFalsy()->uuid(),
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
