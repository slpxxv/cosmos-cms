<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Model;

use Cosmos\Cms\Domain\Exception\InvalidContent;

/** A piece of content shown on many pages, found by its code. */
final class Block
{
    public function __construct(
        private readonly ?int $id,
        private string $code,
        private string $title,
        private string $content,
        private bool $active = true,
    ) {
        $this->update($code, $title, $content, $active);
    }

    public function update(string $code, string $title, string $content, bool $active): void
    {
        $code = trim($code);
        if (preg_match('/^[a-z0-9_-]{1,64}$/', $code) !== 1) {
            throw InvalidContent::because('A block code has up to 64 lowercase letters, digits, "_" or "-".');
        }
        if (trim($title) === '' || mb_strlen($title) > 191) {
            throw InvalidContent::because('A block needs a title of up to 191 characters.');
        }

        $this->code = $code;
        $this->title = trim($title);
        $this->content = $content;
        $this->active = $active;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return ['id' => $this->id, 'code' => $this->code, 'title' => $this->title, 'content' => $this->content, 'is_active' => $this->active];
    }

    /** @param array<string, mixed> $data saved state: not validated again */
    public static function fromSnapshot(array $data): self
    {
        $reflection = new \ReflectionClass(self::class);
        $block = $reflection->newInstanceWithoutConstructor();
        foreach (['id' => 'id', 'code' => 'code', 'title' => 'title', 'content' => 'content', 'active' => 'is_active'] as $property => $key) {
            $reflection->getProperty($property)->setValue($block, $data[$key]);
        }

        return $block;
    }
}
