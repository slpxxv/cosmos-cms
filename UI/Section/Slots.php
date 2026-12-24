<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Cms\Domain\Model\Section;

/**
 * The places of an element that holds other elements. The value of $field, split by
 * $separator, gives one place each; without a field there is one place.
 */
final readonly class Slots
{
    /**
     * @param  list<string>|null  $accepts  codes of the only elements allowed inside
     * @param  list<string>  $starts  codes of the elements a new one begins with
     */
    public function __construct(
        public ?string $field = null,
        public string $separator = '-',
        public string $label = '',
        public ?array $accepts = null,
        public array $starts = [],
    ) {}

    /** @return non-empty-list<string> */
    public function parts(Section $section): array
    {
        $parts = $this->field === null || $this->separator === '' ? [] : explode($this->separator, $section->text($this->field));

        return array_values(array_filter(array_map('trim', $parts), fn (string $part) => $part !== '')) ?: [''];
    }
}
