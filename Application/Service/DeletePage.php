<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Illuminate\Database\ConnectionInterface;

final readonly class DeletePage
{
    public function __construct(
        private PageRepository $pages,
        private UrlRewriter $rewriter,
        private ConnectionInterface $db,
    ) {}

    public function handle(int $id): void
    {
        if ($this->pages->find($id)?->isHome()) {
            throw InvalidContent::because('The home page cannot be deleted.');
        }

        $this->db->transaction(function () use ($id): void {
            $this->rewriter->remove('cms_page', $id);
            $this->pages->delete($id);
        });
    }
}
