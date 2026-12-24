<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

abstract class SectionType
{
    protected const string LINK = 'regex:~^(https?://|mailto:|tel:|/(?!/)|#)\S+$~i';

    abstract public function code(): string;

    abstract public function label(): string;

    abstract public function template(): string;

    /**
     * Field types: text, textarea, richtext, code, number, email, color, toggle, select, image.
     *
     * @return list<FormField>
     */
    abstract public function fields(): array;

    /** The heading in the list of elements. */
    public function group(): string
    {
        return __('Elements');
    }

    /** Holds other elements in columns; the "layout" field lists their widths, e.g. "1-2". */
    public function isContainer(): bool
    {
        return false;
    }

    /** Draws its own <section>; stands at the top level only. */
    public function isStandalone(): bool
    {
        return false;
    }

    /** @return array<string, string> values of a newly added element */
    public function defaults(): array
    {
        return [];
    }
}
