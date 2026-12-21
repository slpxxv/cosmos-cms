<?php

use Cosmos\Cms\Domain\Repository\BlockRepository;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\Infrastructure\Persistence\EloquentBlockRepository;
use Cosmos\Cms\Infrastructure\Persistence\EloquentPageRepository;

return [
    'singletons' => [
        PageRepository::class => EloquentPageRepository::class,
        BlockRepository::class => EloquentBlockRepository::class,
    ],
];
