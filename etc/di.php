<?php

use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Domain\Repository\SectionRepository;
use Cosmos\Cms\Infrastructure\Persistence\EloquentBlockRepository;
use Cosmos\Cms\Infrastructure\Persistence\EloquentPageRepository;
use Cosmos\Cms\Infrastructure\Persistence\EloquentSectionRepository;
use Cosmos\Cms\UI\Section\SectionTypes;

return [
    'singletons' => [
        PageRepository::class => EloquentPageRepository::class,
        BlockRepository::class => EloquentBlockRepository::class,
        SectionRepository::class => EloquentSectionRepository::class,
        SectionTypes::class => SectionTypes::class,
    ],
];
