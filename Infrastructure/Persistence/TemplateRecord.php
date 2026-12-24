<?php

declare(strict_types=1);

namespace Cosmos\Cms\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

/** Elements of a page kept under a name, as the JSON of the builder. */
final class TemplateRecord extends Model
{
    protected $table = 'cms_templates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nodes' => 'array'];
    }
}
