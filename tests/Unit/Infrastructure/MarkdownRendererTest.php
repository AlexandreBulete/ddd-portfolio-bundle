<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Tests\Unit\Infrastructure;

use AlexandreBulete\DddPortfolioBundle\Infrastructure\Markdown\MarkdownRenderer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MarkdownRendererTest extends TestCase
{
    #[Test]
    public function a_description_is_rendered_without_raw_html_or_unsafe_links(): void
    {
        $html = (new MarkdownRenderer())->toHtml("Ink on **paper**.\n\n<script>alert(1)</script>\n\n[x](javascript:alert(1))");

        self::assertStringContainsString('<strong>paper</strong>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('javascript:', $html);
    }
}
