<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Twig;

use AlexandreBulete\DddPortfolioBundle\Infrastructure\Markdown\MarkdownRenderer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * `work.description|work_markdown` renders a work's description, safe to
 * print as is.
 */
final class PortfolioExtension extends AbstractExtension
{
    public function __construct(
        private readonly MarkdownRenderer $markdown,
    ) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('work_markdown', $this->markdown->toHtml(...), ['is_safe' => ['html']]),
        ];
    }
}
