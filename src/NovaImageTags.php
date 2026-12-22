<?php

namespace Stepanenko3\NovaImageTags;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\FieldCollection;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\SupportsDependentFields;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Nova;
use Laravel\Nova\PerformsValidation;
use ReflectionMethod;
use Throwable;

class NovaImageTags extends Field
{
    use PerformsValidation;
    use SupportsDependentFields;

    /**
     * The field's component.
     *
     * @var string
     */
    public $component = 'nova-image-tags';

    protected FieldCollection $fields;

    protected Collection $rows;

    public function __construct($name, $attribute = null, array $fields = [])
    {
        parent::__construct($name, $attribute);

        $this->rows = collect();

        $this->fields($fields);
        $this->canAddRows();
        $this->canDeleteRows();
    }

    /**
     * Extra fields of every tag; X and Y (percent of the image size) always come first.
     */
    public function fields(array $fields = []): static
    {
        $this->fields = FieldCollection::make([
            Text::make(__('X'), 'x')
                ->rules('required', 'numeric', 'between:0,100'),

            Text::make(__('Y'), 'y')
                ->rules('required', 'numeric', 'between:0,100'),

            ...$fields,
        ]);

        return $this;
    }

    /**
     * The image to place tags on: its URL now, and again whenever the form field `$attribute` changes.
     * `$formatter` turns the value (for example a stored path) into a URL.
     */
    public function image(string $attribute, mixed $value = null, ?callable $formatter = null): static
    {
        $format = fn (mixed $value): mixed => $formatter ? $formatter($value) : $value;

        return $this
            ->withMeta(['image' => $format($value)])
            ->dependsOn(
                $attribute,
                function (NovaImageTags $field, NovaRequest $request, FormData $formData) use ($attribute, $format): void {
                    $field->withMeta(['image' => $format($formData->{$attribute})]);
                },
            );
    }

    public function minRows(?int $minRows = null): static
    {
        return $this->withMeta(['minRows' => $minRows]);
    }

    public function maxRows(?int $maxRows = null): static
    {
        return $this->withMeta(['maxRows' => $maxRows]);
    }

    public function canAddRows(bool $canAddRows = true): static
    {
        return $this->withMeta(['canAddRows' => $canAddRows]);
    }

    public function canDeleteRows(bool $canDeleteRows = true): static
    {
        return $this->withMeta(['canDeleteRows' => $canDeleteRows]);
    }

    /**
     * Inside whitecube/nova-flexible-content the layout is filled without the resource: validate here.
     */
    public function fill(NovaRequest $request, object $model)
    {
        // Layout subclasses too (the package is optional, so its class is named as a string).
        if (is_a($model, 'Whitecube\\NovaFlexibleContent\\Layouts\\Layout')) {
            if ($request->route('resourceId')) {
                $this->resource = $request->findModelOrFail();
            }

            // Resolve the fields explicitly to get valid nova-translatable rules.
            $this->fields->each->resolve($request);
        }

        return parent::fill($request, $model);
    }

    public function getFormattedRules(NovaRequest $request): array
    {
        $rules = static::formatRules(
            $request,
            $this->fields
                ->reject(fn (Field $field) => $field->isReadonly($request))
                ->mapWithKeys(fn (Field $field) => $field->getUpdateRules($request))
                ->mapWithKeys(fn ($value, $key) => ["{$this->attribute}.*.{$key}" => $value])
                ->all(),
        );

        // A resource may change the rules in its own formatRules() (nova-translatable does).
        $resource = $this->resource ? Nova::resourceForModel($this->resource) : null;

        if ($resource) {
            try {
                $formatRules = new ReflectionMethod($resource, 'formatRules');
                $rules = $formatRules->invoke(new $resource($this->resource), $request, $rules) ?: $rules;
            } catch (Throwable) {
                //
            }
        }

        return $rules;
    }

    /**
     * Resolve the field and the fields of every row.
     *
     * @param mixed $resource
     */
    public function resolve($resource, ?string $attribute = null): void
    {
        $request = app(NovaRequest::class);
        $forDisplay = $request->isResourceIndexRequest() || $request->isResourceDetailRequest();

        $attribute ??= $this->attribute;
        $this->rows = $this->buildRows($resource, $attribute);

        if ($forDisplay) {
            $this->rows->each->resolveForDisplay();
        } else {
            $this->rows->each->resolve();
        }

        $this->withMeta([
            'rows' => $this->rows,
            // Empty fields, copied by the form for new rows.
            'fields' => $this->fields->resolve(null),
        ]);

        parent::resolve($resource, $attribute);
    }

    /**
     * The rows stored in the attribute of the resource.
     *
     * @return Collection<int, Row>
     */
    public function buildRows(mixed $resource, string $attribute): Collection
    {
        return collect($this->extractValueFromResource($resource, $attribute))
            ->map(fn (mixed $row) => Row::make($this->fields, (array) $row))
            ->values();
    }

    /**
     * Validate the JSON (or array) sent by the form and set it on the model.
     *
     * @param mixed $requestAttribute
     * @param mixed $model
     * @param mixed $attribute
     */
    protected function fillAttributeFromRequest(NovaRequest $request, $requestAttribute, $model, $attribute): void
    {
        // A field that is not on the form (hidden, readonly) must not overwrite the value with null.
        if (! $request->exists($requestAttribute)) {
            return;
        }

        $value = $request->input($requestAttribute);

        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        $value = is_array($value) ? array_values($value) : null;

        Validator::make([$this->attribute => $value], $this->getFormattedRules($request))->validate();

        $model->{$attribute} = $value;
    }

    protected function extractValueFromResource(mixed $resource, string $attribute): array
    {
        $value = $this->resolveAttribute($resource, $attribute);

        if (is_callable($this->resolveCallback)) {
            $value = call_user_func($this->resolveCallback, $value, $resource, $attribute);
        }

        if ($value instanceof Collection) {
            $value = $value->toArray();
        } elseif (is_string($value)) {
            $value = json_decode($value, true) ?? [];
        }

        // Invalid data: no rows.
        if (! is_array($value)) {
            return [];
        }

        return array_map(fn (mixed $item) => is_array($item) ? (object) $item : $item, $value);
    }
}
