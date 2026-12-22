<?php

namespace Laravel\Nova;

use Laravel\Nova\Http\Requests\NovaRequest;

/** Test stub: only formatRules(), which fills in the {{resourceId}} placeholder like Nova. */
trait PerformsValidation
{
    protected static function formatRules(NovaRequest $request, array $rules): array
    {
        $replacements = array_filter(['{{resourceId}}' => str_replace(['\\', '%'], ['\\\\', '\\%'], (string) $request->route('resourceId'))]);

        if ($replacements === []) {
            return $rules;
        }

        return collect($rules)->map(fn ($rules) => collect($rules)->map(
            fn ($rule) => is_string($rule) ? str_replace(array_keys($replacements), array_values($replacements), $rule) : $rule,
        )->all())->all();
    }
}
