<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Model;

use Cosmos\Cms\Domain\Exception\InvalidContent;

final class Section
{
    /** @param array<string, mixed> $data */
    public function __construct(
        private readonly ?int $id,
        private readonly int $pageId,
        private readonly string $type,
        private string $name,
        private string $anchor,
        private array $data,
        private int $position = 0,
        private bool $active = true,
    ) {
        $this->update($name, $anchor, $data, $active);
    }

    /** @param array<string, mixed> $data */
    public function update(string $name, string $anchor, array $data, bool $active): void
    {
        $name = trim($name);
        $anchor = trim($anchor, " #\t\n");
        if ($name === '' || mb_strlen($name) > 191) {
            throw new InvalidContent('A section needs a name of up to 191 characters.');
        }
        if (preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $anchor) !== 1) {
            throw new InvalidContent('The anchor starts with a letter and may contain lower-case letters, digits, "_" and "-".');
        }

        $this->name = $name;
        $this->anchor = $anchor;
        $this->data = $data;
        $this->active = $active;
    }

    public function placeAt(int $position): void
    {
        $this->position = $position;
    }

    public function activate(bool $active): void
    {
        $this->active = $active;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function pageId(): int
    {
        return $this->pageId;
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

    public function position(): int
    {
        return $this->position;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'id' => $this->id, 'page_id' => $this->pageId, 'type' => $this->type, 'name' => $this->name, 'anchor' => $this->anchor,
            'data' => $this->data, 'position' => $this->position, 'is_active' => $this->active,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromSnapshot(array $data): self
    {
        $reflection = new \ReflectionClass(self::class);
        $section = $reflection->newInstanceWithoutConstructor();
        foreach ([
            'id' => $data['id'], 'pageId' => $data['page_id'], 'type' => $data['type'], 'name' => $data['name'], 'anchor' => $data['anchor'],
            'data' => $data['data'], 'position' => $data['position'], 'active' => $data['is_active'],
        ] as $property => $value) {
            $reflection->getProperty($property)->setValue($section, $value);
        }

        return $section;
    }
}
