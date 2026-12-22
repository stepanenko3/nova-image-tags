<?php

namespace Stepanenko3\NovaImageTags\Tests;

use Illuminate\Validation\ValidationException;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Http\Requests\ResourceDetailRequest;
use Laravel\Nova\Nova;
use PHPUnit\Framework\Attributes\Test;
use stdClass;
use Stepanenko3\NovaImageTags\NovaImageTags;

class NovaImageTagsTest extends TestCase
{
    #[Test]
    public function it_registers_the_built_assets_when_nova_is_served(): void
    {
        event(new ServingNova(request()));

        $this->assertStringEndsWith('dist/js/field.js', Nova::$scripts['nova-image-tags']);
        $this->assertStringEndsWith('dist/css/field.css', Nova::$styles['nova-image-tags']);
    }

    #[Test]
    public function it_resolves_rows_from_json_with_x_and_y_first(): void
    {
        $field = NovaImageTags::make('Tags', 'tags', [Text::make('Title', 'title')]);

        $field->resolve(['tags' => '[{"x":"10.5","y":"20","title":"Lamp"},{"x":"50","y":"60","title":"Sofa"}]']);

        $data = json_decode(json_encode($field), true);

        $this->assertSame(['x', 'y', 'title'], array_column($data['fields'], 'attribute'));
        $this->assertCount(2, $data['rows']);
        $this->assertSame(['10.5', '20', 'Lamp'], array_column($data['rows'][0]['fields'], 'value'));
        $this->assertSame(['50', '60', 'Sofa'], array_column($data['rows'][1]['fields'], 'value'));
        // The empty fields for new rows are not filled with the last row.
        $this->assertSame([null, null, null], array_column($data['fields'], 'value'));
        $this->assertTrue($data['canAddRows']);
        $this->assertTrue($data['canDeleteRows']);
    }

    #[Test]
    public function rows_have_their_own_fields(): void
    {
        $field = NovaImageTags::make('Tags', 'tags');
        $field->resolve(['tags' => [['x' => 1, 'y' => 2], ['x' => 3, 'y' => 4]]]);

        $data = json_decode(json_encode($field), true);

        $this->assertSame([1, 2], array_column($data['rows'][0]['fields'], 'value'));
        $this->assertSame([3, 4], array_column($data['rows'][1]['fields'], 'value'));
    }

    #[Test]
    public function invalid_or_missing_values_give_no_rows(): void
    {
        foreach ([null, '', 'not json', '"a string"', 42] as $value) {
            $field = NovaImageTags::make('Tags', 'tags');
            $field->resolve(['tags' => $value]);

            $this->assertSame([], json_decode(json_encode($field), true)['rows'], var_export($value, true));
        }
    }

    #[Test]
    public function it_resolves_rows_for_display_on_detail_and_index(): void
    {
        $this->app->instance(NovaRequest::class, ResourceDetailRequest::create('/'));

        $field = NovaImageTags::make('Tags', 'tags', [
            Text::make('Title', 'title')->displayUsing(fn ($value) => strtoupper($value)),
        ]);
        $field->resolve(['tags' => [['x' => 1, 'y' => 2, 'title' => 'lamp']]]);

        $this->assertSame('LAMP', json_decode(json_encode($field), true)['rows'][0]['fields'][2]['value']);
    }

    #[Test]
    public function it_validates_and_fills_the_model(): void
    {
        $field = NovaImageTags::make('Tags', 'tags', [Text::make('Title', 'title')->rules('required')]);
        $model = new stdClass();

        $field->fill(NovaRequest::create('/', 'POST', ['tags' => '[{"x":"10","y":"20","title":"Lamp"}]']), $model);
        $this->assertSame([['x' => '10', 'y' => '20', 'title' => 'Lamp']], $model->tags);

        // An API client may send an array.
        $field->fill(NovaRequest::create('/', 'POST', ['tags' => [['x' => 1, 'y' => 2, 'title' => 'Sofa']]]), $model);
        $this->assertSame([['x' => 1, 'y' => 2, 'title' => 'Sofa']], $model->tags);

        try {
            $field->fill(NovaRequest::create('/', 'POST', ['tags' => '[{"x":"150","y":"20","title":""}]']), $model);
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(['tags.0.x', 'tags.0.title'], array_keys($e->errors()));
        }
    }

    #[Test]
    public function a_request_without_the_field_keeps_the_value(): void
    {
        $model = new stdClass();
        $model->tags = [['x' => 1, 'y' => 2]];

        NovaImageTags::make('Tags', 'tags')->fill(NovaRequest::create('/', 'POST', ['name' => 'Room']), $model);

        $this->assertSame([['x' => 1, 'y' => 2]], $model->tags);
    }

    #[Test]
    public function the_image_is_formatted_now_and_when_the_dependent_field_changes(): void
    {
        $field = NovaImageTags::make('Tags', 'tags')
            ->image('photo', 'rooms/1.jpg', fn ($path) => $path ? "/storage/{$path}" : null)
            ->minRows(1)
            ->maxRows(5)
            ->canDeleteRows(false);

        $this->assertSame('/storage/rooms/1.jpg', $field->meta['image']);
        $this->assertSame([1, 5, false], [$field->meta['minRows'], $field->meta['maxRows'], $field->meta['canDeleteRows']]);

        // What Nova does when "photo" changes on the form.
        [$dependency] = $field->fieldDependencies;
        $this->assertSame('photo', $dependency['attributes']);
        ($dependency['mixin'])($field, NovaRequest::create('/'), new FormData(['photo' => 'rooms/2.jpg']));

        $this->assertSame('/storage/rooms/2.jpg', $field->meta['image']);
    }
}
