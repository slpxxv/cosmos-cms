<?php

declare(strict_types=1);

namespace Cosmos\Cms\Domain\Model;

use Cosmos\Cms\Domain\Exception\InvalidContent;

final class Page
{
    /** The page shown at "/". It cannot be renamed or deleted. */
    public const string HOME = 'home';

    public function __construct(
        private readonly ?int $id,
        private string $title,
        private string $identifier,
        private string $content,
        private string $metaTitle = '',
        private string $metaDescription = '',
        private bool $active = true,
        private bool $indexed = true,
        private string $layout = '',
        private string $heading = '',
    ) {
        $this->update($title, $identifier, $content, $metaTitle, $metaDescription, $active, $indexed, $layout, $heading);
    }

    public function update(string $title, string $identifier, string $content, string $metaTitle, string $metaDescription, bool $active, bool $indexed = true, string $layout = '', string $heading = ''): void
    {
        $title = trim($title);
        $identifier = mb_strtolower(trim($identifier, " /\t\n"));
        if ($title === '' || mb_strlen($title) > 191) {
            throw InvalidContent::because('A page needs a title of up to 191 characters.');
        }
        if (preg_match('#^[\p{L}\p{N}._-]+(/[\p{L}\p{N}._-]+)*$#u', $identifier) !== 1 || mb_strlen($identifier) > 191) {
            throw InvalidContent::because('The address may contain letters, digits, ".", "_", "-" and "/".');
        }
        if (preg_match('/^[a-z0-9-]{0,32}$/', $layout) !== 1) {
            throw InvalidContent::because('Unknown page layout.');
        }
        if (isset($this->identifier) && $this->identifier === self::HOME && $identifier !== self::HOME) {
            throw InvalidContent::because('The address of the home page cannot change.');
        }

        $this->title = $title;
        $this->identifier = $identifier;
        $this->content = $content;
        $this->metaTitle = trim($metaTitle);
        $this->metaDescription = trim($metaDescription);
        $this->active = $active;
        $this->indexed = $indexed;
        $this->layout = $layout;
        $this->heading = trim($heading);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function identifier(): string
    {
        return $this->identifier;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function metaTitle(): string
    {
        return $this->metaTitle;
    }

    public function metaDescription(): string
    {
        return $this->metaDescription;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /** May appear in search results and the sitemap. */
    public function isIndexed(): bool
    {
        return $this->indexed;
    }

    /** Shown above the content; '' for none. */
    public function heading(): string
    {
        return $this->heading;
    }

    /** Name of the page layout; '' leaves it to the theme. */
    public function layout(): string
    {
        return $this->layout;
    }

    public function isHome(): bool
    {
        return $this->identifier === self::HOME;
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'identifier' => $this->identifier, 'content' => $this->content,
            'meta_title' => $this->metaTitle, 'meta_description' => $this->metaDescription, 'is_active' => $this->active,
            'is_indexed' => $this->indexed, 'layout' => $this->layout, 'heading' => $this->heading,
        ];
    }

    /** @param array<string, mixed> $data saved state: not validated again */
    public static function fromSnapshot(array $data): self
    {
        $reflection = new \ReflectionClass(self::class);
        $page = $reflection->newInstanceWithoutConstructor();
        foreach ([
            'id' => $data['id'], 'title' => $data['title'], 'identifier' => $data['identifier'], 'content' => $data['content'],
            'metaTitle' => $data['meta_title'], 'metaDescription' => $data['meta_description'], 'active' => $data['is_active'],
            'indexed' => $data['is_indexed'], 'layout' => $data['layout'], 'heading' => $data['heading'],
        ] as $property => $value) {
            $reflection->getProperty($property)->setValue($page, $value);
        }

        return $page;
    }
}
