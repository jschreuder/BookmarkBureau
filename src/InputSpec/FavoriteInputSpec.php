<?php declare(strict_types=1);

namespace jschreuder\BookmarkBureau\InputSpec;

use InvalidArgumentException;
use jschreuder\BookmarkBureau\Util\Filter;
use jschreuder\Middle\Exception\ValidationFailedException;
use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\ValidatorBuilder as Validator;

final class FavoriteInputSpec implements InputSpecInterface
{
    private const array FIELDS = ["dashboard_id", "link_id", "sort_order"];

    #[\Override]
    public function getAvailableFields(): array
    {
        return self::FIELDS;
    }

    /** @return array{dashboard_id: string, link_id: string, sort_order: ?int} */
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
                "link_id" => Filter::start($rawData, "link_id", "")
                    ->string(allowNull: false)
                    ->trim()
                    ->done(),
                "sort_order" => Filter::start($rawData, "sort_order", null)
                    ->int()
                    ->done(),
                default => throw new InvalidArgumentException(
                    "Unknown field: {$field}",
                ),
            };
        }

        /** @var array{dashboard_id: string, link_id: string, sort_order: ?int} */
        return $filtered;
    }

    /** @param array{dashboard_id: string, link_id: string, sort_order: ?int} $data */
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
                "link_id" => $validator = $validator->key(
                    "link_id",
                    Validator::notFalsy()->uuid(),
                ),
                "sort_order" => $validator = $validator->key(
                    "sort_order",
                    Validator::undefOr(Validator::intType()),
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
