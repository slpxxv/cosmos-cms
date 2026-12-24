<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;

abstract class SectionType
{
    protected const string LINK = 'regex:~^((https?://|mailto:|tel:)\S+|/(?!/)\S*|#\S*)$~i';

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

    /** The inside of an <svg viewBox="0 0 24 24"> drawn with lines. */
    public function icon(): string
    {
        return '<rect x="4" y="5" width="16" height="14" rx="1"/>';
    }

    /** Not null for an element that holds other elements. */
    public function slots(): ?Slots
    {
        return null;
    }

    /** Draws its own <section>; stands at the top level only. */
    public function isStandalone(): bool
    {
        return false;
    }

    /** Stands at the top level only. */
    public function isTopLevel(): bool
    {
        return $this->isStandalone();
    }

    /** False: not in the list of elements, only added by its parent. */
    public function isListed(): bool
    {
        return true;
    }

    /** @return array<string, string> values of a newly added element */
    public function defaults(): array
    {
        return [];
    }
}
