<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

abstract class SectionType
{
    abstract public function code(): string;

    abstract public function label(): string;

    abstract public function template(): string;

    /** @return list<FormField> */
    abstract public function fields(): array;
}
