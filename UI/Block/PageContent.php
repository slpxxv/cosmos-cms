<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Cms\Application\Service\ContentRenderer;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class PageContent extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly ContentRenderer $renderer)
    {
        parent::__construct($files, $engine);
    }

    protected function beforeToHtml(): void
    {
        $page = $this->pageData('page');
        $this->setData('html', $page === null ? '' : ($page->heading() === '' ? '' : '<h1 class="cms-title">'.e($page->heading()).'</h1>').$this->renderer->render($page->content()));
    }
}
