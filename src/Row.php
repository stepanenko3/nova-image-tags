<?php

namespace Stepanenko3\NovaImageTags;

use Closure;
use JsonSerializable;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\FieldCollection;

class Row implements JsonSerializable
{
    final public function __construct(
        protected FieldCollection $fields,
        protected array $attributes = [],
    ) {}

    /**
     * A row with its own copy of the fields.
     */
    public static function make(FieldCollection $fields, array $attributes = []): static
    {
        return new static(
            $fields->map(fn (Field $field) => static::cloneField($field)),
            $attributes,
        );
    }

    protected static function cloneField(Field $original): Field
    {
        $field = clone $original;

        foreach (['displayCallback', 'resolveCallback', 'fillCallback', 'requiredCallback'] as $callback) {
            if (! ($field->{$callback} ?? null) instanceof Closure) {
                continue;
            }

            // A static closure cannot be bound (bindTo() returns null): keep it as it is.
            $field->{$callback} = $field->{$callback}->bindTo($field) ?? $field->{$callback};
        }

        return $field;
    }

    public function resolve(): void
    {
        $this->fields->each->resolve($this->attributes);
    }

    public function resolveForDisplay(): void
    {
        $this->fields->each->resolveForDisplay($this->attributes);
    }

    public function fields(): FieldCollection
    {
        return $this->fields;
    }

    public function jsonSerialize(): array
    {
        return [
            'fields' => $this->fields->jsonSerialize(),
        ];
    }
}
