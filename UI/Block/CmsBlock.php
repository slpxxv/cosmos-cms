<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Block;

use Cosmos\Cms\Application\Service\ContentRenderer;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

/**
 * A CMS block anywhere in a layout:
 *
 *   {"block": "footer.contact", "class": "Cosmos\\Cms\\UI\\Block\\CmsBlock",
 *    "component": "Cosmos_Cms::Content", "args": {"code": "contact"}}
 */
final class CmsBlock extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly ContentRenderer $renderer)
    {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Cms::content';
    }

    protected function beforeToHtml(): void
    {
        $this->setData('html', $this->renderer->block((string) $this->getData('code')));
    }
}
