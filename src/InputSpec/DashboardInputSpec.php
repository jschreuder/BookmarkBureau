<?php declare(strict_types=1);

namespace jschreuder\BookmarkBureau\InputSpec;

use InvalidArgumentException;
use jschreuder\BookmarkBureau\Util\Filter;
use jschreuder\Middle\Exception\ValidationFailedException;
use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\ValidatorBuilder as Validator;

final class DashboardInputSpec implements InputSpecInterface
{
    private const array FIELDS = [
        "dashboard_id",
        "title",
        "description",
        "icon",
    ];

    #[\Override]
    public function getAvailableFields(): array
    {
        return self::FIELDS;
    }

    /** @return array{dashboard_id: string, title: string, description: ?string, icon: ?string} */
    #[\Override]
    public function filter(array $rawData, ?array $fields = null): array
    {
        $filtered = [];
        $fields ??= $this->getAvailableFields();
        foreach ($fields as $field) {
            $filtered[$field] = match ($field) {
                "dashboard_id" => Filter::start($rawData, "dashboard_id", "")
                    ->string(allowNull: false)
                    ->trim()
                    ->done(),
                "title" => Filter::start($rawData, "title", "")
                    ->string(allowNull: false)
                    ->trim()
                    ->striptags()
                    ->done(),
                "description" => Filter::start($rawData, "description", null)
                    ->string()
                    ->trim()
                    ->striptags()
                    ->done(),
                "icon" => Filter::start($rawData, "icon", null)
                    ->string()
                    ->trim()
                    ->done(),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        /** @var array{dashboard_id: string, title: string, description: ?string, icon: ?string} */
        return $filtered;
    }

    /** @param array{dashboard_id: string, title: string, description: ?string, icon: ?string} $data */
    #[\Override]
    public function validate(array $data, ?array $fields = null): void
    {
        $validator = Validator::arrayType();
        $fields ??= $this->getAvailableFields();
        foreach ($fields as $field) {
            match ($field) {
                "dashboard_id" => $validator = $validator->key(
                    "dashboard_id",
                    Validator::notFalsy()->uuid(),
                ),
                "title" => $validator = $validator->key(
                    "title",
                    Validator::after(static fn($i) => is_int($i) ? (string) $i : $i, Validator::notBlank()->length(Validator::between(1, 256))),
                ),
                "description" => $validator = $validator->key(
                    "description",
                    Validator::undefOr(Validator::stringType()),
                ),
                "icon" => $validator = $validator->key(
                    "icon",
                    Validator::undefOr(Validator::stringType()),
                ),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        try {
            $validator->assert($data);
        } catch (ValidationException $exception) {
            // Get all error messages as an array
            throw new ValidationFailedException($exception->getMessages());
        }
    }
}
