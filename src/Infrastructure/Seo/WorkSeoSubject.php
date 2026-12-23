<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddPortfolioBundle\Application\Check\WorkChecker;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubject;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubjectInterface;
use AlexandreBulete\DddSeoBundle\Infrastructure\Symfony\Form\SeoPreviewVariablesInterface;

/**
 * A work's SEO variables, for the back office's checks: title, description
 * (its summary, else the start of its text), category, site, and its
 * address. A work's template gives seo_head the same ones.
 */
final readonly class WorkSeoSubject implements SeoSubjectInterface
{
    public const string KIND = WorkSeoContent::KIND;

    public function __construct(
        private WorkRepositoryInterface $works,
        private CategoryRepositoryInterface $categories,
        private PublicPages $publicPages,
        private ?SeoPreviewVariablesInterface $common = null,
    ) {}

    public function checkKind(): string
    {
        return WorkChecker::KIND;
    }

    public function seoKind(): string
    {
        return self::KIND;
    }

    public function subjects(array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            try {
                $asGiven[(string) WorkId::fromString($id)] = $id;
            } catch (\InvalidArgumentException) {
            }
        }
        $common = $this->common?->variables() ?? [];

        $subjects = [];
        foreach ($this->works->findByIds(array_map(WorkId::fromString(...), array_keys($asGiven))) as $work) {
            $category = null;
            if ($work->category !== null) {
                foreach ($this->categories->versionsOf($work->category) as $version) {
                    if ($version->locale->equals($work->locale) || $category === null) {
                        $category = $version->name;
                    }
                }
            }
            $subjects[$asGiven[(string) $work->id]] = new SeoSubject($work->id->toRfc4122(), [
                ...$common,
                'title' => $work->title,
                'description' => Excerpt::of($work->summary ?? $work->description),
                'category' => $category ?? '',
                'url' => $this->publicPages->url(PublicPages::WORK, $work->slug->value(), $work->locale->value(), category: $work->category),
            ]);
        }

        return $subjects;
    }
}
