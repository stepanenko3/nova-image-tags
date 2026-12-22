<?php

namespace Laravel\Nova\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Test-only stand-in for Laravel Nova's NovaRequest.
 */
class NovaRequest extends FormRequest
{
    // Like Nova, the form sends editMode=create|attach|update|update-attached.
    public function isCreateOrAttachRequest(): bool
    {
        return in_array($this->input('editMode'), ['create', 'attach'], true);
    }

    public function findModelOrFail($resourceId = null)
    {
        throw new \LogicException('Not available in the Nova test stub.');
    }

    // Nova tells index and detail requests apart by their request class.
    public function isResourceIndexRequest(): bool
    {
        return $this instanceof ResourceIndexRequest;
    }

    public function isResourceDetailRequest(): bool
    {
        return $this instanceof ResourceDetailRequest;
    }

    public function isUpdateOrUpdateAttachedRequest(): bool
    {
        return in_array($this->input('editMode'), ['update', 'update-attached'], true);
    }
}
