<?php

namespace Laravel\Nova\Fields;

// Test stub. In Nova 5, Field itself has no dependsOn(): each field class opts in with this trait.
trait SupportsDependentFields
{
    /** @var array<int, array{attributes: mixed, mixin: mixed, mode: string|null}> */
    public array $fieldDependencies = [];

    public function dependsOn(Field|array|string $attributes, callable|string $mixin): static
    {
        $this->fieldDependencies[] = ['attributes' => $attributes, 'mixin' => $mixin, 'mode' => null];

        return $this;
    }

    public function dependsOnCreating(Field|array|string $attributes, callable|string $mixin): static
    {
        $this->fieldDependencies[] = ['attributes' => $attributes, 'mixin' => $mixin, 'mode' => 'create'];

        return $this;
    }

    public function dependsOnUpdating(Field|array|string $attributes, callable|string $mixin): static
    {
        $this->fieldDependencies[] = ['attributes' => $attributes, 'mixin' => $mixin, 'mode' => 'update'];

        return $this;
    }
}
