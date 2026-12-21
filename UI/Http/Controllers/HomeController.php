<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Http\Controllers;

use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\Cms\UI\Http\PageView;
use Cosmos\Framework\View\Result\Page as Result;

final class HomeController
{
    public function __invoke(PageRepository $pages): Result
    {
        $page = $pages->findByIdentifier(Page::HOME);
        abort_unless($page?->isActive() === true, 404);

        return PageView::make($page);
    }
}
