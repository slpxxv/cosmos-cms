<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Container\Container;
use LogicException;

final class SectionTypes
{
    /** @var array<string, SectionType>|null */
    private ?array $types = null;

    public function __construct(private readonly ModuleRegistry $modules, private readonly Container $container) {}

    /** @return array<string, SectionType> */
    public function all(): array
    {
        if ($this->types === null) {
            $this->types = [];
            foreach ($this->modules->collect('cms_sections.php') as $module => $classes) {
                foreach ($classes as $class) {
                    $type = $this->container->make($class);
                    if (! $type instanceof SectionType) {
                        throw new LogicException(sprintf('%s: %s must extend %s.', $module, $class, SectionType::class));
                    }
                    $this->types[$type->code()] = $type;
                }
            }
        }

        return $this->types;
    }

    public function find(string $code): ?SectionType
    {
        return $this->all()[$code] ?? null;
    }
}
