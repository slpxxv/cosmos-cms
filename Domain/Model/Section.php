<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Model;

use Cosmos\Cms\Domain\Exception\InvalidContent;

final readonly class Section
{
    /**
     * @param  array<string, mixed>  $data
     * @param  int  $column  the column of the parent that holds this section
     * @param  list<Section>  $children
     */
    public function __construct(
        private string $type,
        private string $name,
        private string $anchor,
        private array $data = [],
        private bool $active = true,
        private int $column = 0,
        private array $children = [],
    ) {}

    /** @throws InvalidContent */
    public function assertValid(): void
    {
        if (trim($this->name) === '' || mb_strlen($this->name) > 191) {
            throw InvalidContent::because('An element needs a name of up to 191 characters.');
        }
        if (preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $this->anchor) !== 1) {
            throw InvalidContent::because(':name: the anchor starts with a letter and may contain lower-case letters, digits, "_" and "-".', ['name' => $this->name]);
        }
        if ($this->column < 0 || $this->column > 11) {
            throw InvalidContent::because(':name: wrong column.', ['name' => $this->name]);
        }
        foreach ($this->children as $child) {
            $child->assertValid();
        }
    }

    public function type(): string
    {
        return $this->type;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function anchor(): string
    {
        return $this->anchor;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    public function text(string $key): string
    {
        $value = $this->data[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    /** @return list<string> the non-empty lines of a multi-line field */
    public function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $this->text($key))), fn (string $line) => $line !== ''));
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function column(): int
    {
        return $this->column;
    }

    /** @return list<Section> */
    public function children(): array
    {
        return $this->children;
    }

    /** @return list<Section> this one and everything inside it */
    public function flatten(): array
    {
        return array_merge([$this], ...array_map(fn (Section $child) => $child->flatten(), $this->children));
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $data = $this->data;
        ksort($data);

        return [
            'type' => $this->type, 'name' => $this->name, 'anchor' => $this->anchor, 'data' => $data, 'is_active' => $this->active,
            'column' => $this->column, 'children' => array_map(fn (Section $child) => $child->snapshot(), $this->children),
        ];
    }
}
