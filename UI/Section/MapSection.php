<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

final class MapSection extends SectionType
{
    public function code(): string
    {
        return 'map';
    }

    public function label(): string
    {
        return __('Map');
    }

    public function group(): string
    {
        return __('Media');
    }

    public function icon(): string
    {
        return '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2"/>';
    }

    public function template(): string
    {
        return 'Cosmos_Cms::section/map';
    }

    public static function source(float $latitude, float $longitude, int $zoom): string
    {
        $width = 360 / 2 ** $zoom * 2;
        $height = $width * cos(deg2rad($latitude)) / 2;
        $box = array_map(fn (float $value) => sprintf('%.5F', $value), [$longitude - $width / 2, $latitude - $height / 2, $longitude + $width / 2, $latitude + $height / 2]);

        return 'https://www.openstreetmap.org/export/embed.html?'.http_build_query(['bbox' => implode(',', $box), 'layer' => 'mapnik', 'marker' => sprintf('%.5F,%.5F', $latitude, $longitude)]);
    }

    public function defaults(): array
    {
        return ['latitude' => '52.2297', 'longitude' => '21.0122', 'zoom' => '14', 'height' => 'medium'];
    }

    public function fields(): array
    {
        return [
            FormField::make('latitude', __('Latitude'))->type('number')->rules(['required', 'between:-85,85']),
            FormField::make('longitude', __('Longitude'))->type('number')->rules(['required', 'between:-180,180']),
            FormField::make('zoom', __('Zoom'))->type('select', ['5' => __('Country'), '9' => __('Region'), '12' => __('City'), '14' => __('District'), '16' => __('Street')])->rules(['required']),
            FormField::make('height', __('Height'))->type('select', ['small' => __('Small'), 'medium' => __('Medium'), 'large' => __('Large')])->rules(['required']),
            FormField::make('title', __('Title'))->rules(['nullable', 'string', 'max:191'])->comment(__('Read by screen readers. The map comes from OpenStreetMap.')),
        ];
    }
}
