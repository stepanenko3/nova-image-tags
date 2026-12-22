# Nova Image Tags picker

[![Latest Version on Packagist](https://img.shields.io/packagist/v/stepanenko3/laravel-runtime-config.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-runtime-config)
[![Total Downloads](https://img.shields.io/packagist/dt/stepanenko3/laravel-runtime-config.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-runtime-config)
[![License](https://poser.pugx.org/stepanenko3/laravel-runtime-config/license)](https://packagist.org/packages/stepanenko3/laravel-runtime-config)

![screenshot of field](screenshots/field.png)

## Description

.

## Usage

Tags are stored as JSON in one attribute: cast it to `array` (or `json`) on the model.

```php
// app/Models/Room.php
protected function casts(): array
{
    return ['tags' => 'array'];
}
```

```php
use Illuminate\Support\Facades\Storage;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Text;
use Stepanenko3\NovaImageTags\NovaImageTags;

public function fields(NovaRequest $request): array
{
    return [
        Image::make('Photo', 'photo'),

        // Click on the image to add a tag. X and Y (percent of the image) are always the first fields.
        NovaImageTags::make('Tags', 'tags', [
            Text::make('Title', 'title')->rules('required'),
        ])
            // The image: the current value of `photo`, formatted to a URL,
            // and again whenever the `photo` field changes on the form.
            ->image('photo', $this->photo, fn ($path) => $path ? Storage::url($path) : null)
            ->minRows(1)
            ->maxRows(10)
            ->canDeleteRows(true),
    ];
}
```

## Install

Via Composer

```bash
composer require stepanenko3/nova-image-tags
```

## Requirements

- PHP 8.2+
- Laravel 12 or 13
- Laravel Nova 5

## Screenshots

![screenshot of field](screenshots/field-dark.png)

## Credits

- [Artem Stepanenko](https://github.com/stepanenko3)

## Contributing

Thank you for considering contributing to this package! Please create a pull request with your contributions with detailed explanation of the changes you are proposing.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE.md).
