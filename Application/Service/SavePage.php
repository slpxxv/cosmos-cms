<?php

declare(strict_types=1);

namespace Cosmos\Cms\Application\Service;

use Cosmos\Cms\Domain\Exception\InvalidContent;
use Cosmos\Cms\Domain\Model\Page;
use Cosmos\Cms\Domain\Repository\PageRepository;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Illuminate\Database\ConnectionInterface;

final readonly class SavePage
{
    public function __construct(
        private PageRepository $pages,
        private UrlRewriter $rewriter,
        private ConnectionInterface $db,
    ) {}

    /** @param array<string, mixed> $data title, identifier, content, meta_title, meta_description, is_active, is_indexed, layout, heading */
    public function handle(?int $id, array $data): Page
    {
        $values = [
            (string) $data['title'], (string) $data['identifier'], (string) ($data['content'] ?? ''),
            (string) ($data['meta_title'] ?? ''), (string) ($data['meta_description'] ?? ''), (bool) ($data['is_active'] ?? true),
            (bool) ($data['is_indexed'] ?? true), (string) ($data['layout'] ?? ''), (string) ($data['heading'] ?? ''),
        ];

        return $this->db->transaction(function () use ($id, $values): Page {
            if ($id === null) {
                $page = new Page(null, ...$values);
            } else {
                $page = $this->pages->find($id) ?? throw InvalidContent::because('Page not found.');
                $page->update(...$values);
            }
            $holder = $this->pages->findByIdentifier($page->identifier());
            if ($holder !== null && $holder->id() !== $id) {
                throw InvalidContent::because('Another page already uses "/:path".', ['path' => $page->identifier()]);
            }

            $saved = $this->pages->save($page);
            // The home page lives at "/", every other one at its own address (the old one redirects).
            if (! $saved->isHome()) {
                $this->rewriter->assign('cms_page', (int) $saved->id(), $saved->identifier());
            }

            return $saved;
        });
    }
}
