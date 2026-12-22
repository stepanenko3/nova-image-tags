<?php

namespace Laravel\Nova\Fields;

use JsonSerializable;

/** Test-only stand-in: the constructor, meta and serialization of Nova's Field. */
abstract class Field implements JsonSerializable
{
    public $component;

    public $name;

    public $attribute;

    public $value;

    public $resolveCallback;

    public $displayCallback;

    public $fillCallback;

    public $requiredCallback;

    public $resource;

    public $showOnIndex = true;

    public $meta = [];

    public function __construct($name, $attribute = null, ?callable $resolveCallback = null)
    {
        $this->name = $name;
        $this->attribute = $attribute ?? str_replace(' ', '_', strtolower($name));
        $this->resolveCallback = $resolveCallback;
    }

    public static function make(...$arguments): static
    {
        return new static(...$arguments);
    }

    public $showOnCreation = true;

    public $readonlyCallback;

    public $rules = [];

    public $creationRules = [];

    public $updateRules = [];

    public $sortable = false;

    public function hideFromIndex(): static
    {
        $this->showOnIndex = false;

        return $this;
    }

    public function hideWhenCreating(): static
    {
        $this->showOnCreation = false;

        return $this;
    }

    public function exceptOnForms(): static
    {
        return $this;
    }

    public function onlyOnDetail(): static
    {
        $this->showOnIndex = false;

        return $this;
    }

    public function sortable(): static
    {
        $this->sortable = true;

        return $this;
    }

    public function readonly($callback = true): static
    {
        $this->readonlyCallback = $callback;

        return $this;
    }

    public function rules($rules): static
    {
        $this->rules = is_array($rules) ? $rules : func_get_args();

        return $this;
    }

    public function creationRules($rules): static
    {
        $this->creationRules = is_array($rules) ? $rules : func_get_args();

        return $this;
    }

    public function updateRules($rules): static
    {
        $this->updateRules = is_array($rules) ? $rules : func_get_args();

        return $this;
    }

    public function displayUsing(callable $displayCallback): static
    {
        $this->displayCallback = $displayCallback;

        return $this;
    }

    public function withMeta(array $meta): static
    {
        $this->meta = array_merge($this->meta, $meta);

        return $this;
    }

    // Nova 5 declares no return type here (children may add one).
    public function fill(\Laravel\Nova\Http\Requests\NovaRequest $request, object $model)
    {
        return $this->fillAttributeFromRequest($request, $this->attribute, $model, $this->attribute);
    }

    public function resolve($resource, ?string $attribute = null): void
    {
        $this->resource = $resource;
        $attribute = $attribute ?? $this->attribute;
        $value = $this->resolveAttribute($resource, $attribute);

        $this->value = is_callable($this->resolveCallback)
            ? call_user_func($this->resolveCallback, $value, $resource, $attribute)
            : $value;
    }

    public function resolveForDisplay($resource, ?string $attribute = null): void
    {
        $this->resolve($resource, $attribute);

        if (is_callable($this->displayCallback)) {
            $this->value = call_user_func($this->displayCallback, $this->value, $resource, $attribute ?? $this->attribute);
        }
    }

    protected function resolveAttribute($resource, string $attribute): mixed
    {
        return data_get($resource, str_replace('->', '.', $attribute));
    }

    public function isReadonly(\Laravel\Nova\Http\Requests\NovaRequest $request): bool
    {
        return is_callable($this->readonlyCallback)
            ? (bool) call_user_func($this->readonlyCallback, $request)
            : (bool) $this->readonlyCallback;
    }

    public function getRules(\Laravel\Nova\Http\Requests\NovaRequest $request): array
    {
        return [$this->attribute => $this->rules];
    }

    public function getCreationRules(\Laravel\Nova\Http\Requests\NovaRequest $request): array
    {
        return [$this->attribute => array_merge($this->rules, $this->creationRules)];
    }

    public function getUpdateRules(\Laravel\Nova\Http\Requests\NovaRequest $request): array
    {
        return [$this->attribute => array_merge($this->rules, $this->updateRules)];
    }

    protected function fillAttributeFromRequest(\Laravel\Nova\Http\Requests\NovaRequest $request, $requestAttribute, $model, $attribute)
    {
        if ($request->exists($requestAttribute)) {
            $model->{$attribute} = $request[$requestAttribute];
        }
    }

    public function jsonSerialize(): array
    {
        return array_merge([
            'component' => $this->component,
            'name' => $this->name,
            'attribute' => $this->attribute,
            'uniqueKey' => $this->attribute . '-default-' . $this->component,
            'value' => $this->value,
        ], $this->meta);
    }
}
