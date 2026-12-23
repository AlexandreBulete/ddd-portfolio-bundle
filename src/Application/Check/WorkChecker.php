<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Check;

use AlexandreBulete\DddFoundation\Application\Check\CheckStatus;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheck;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheckerInterface;
use AlexandreBulete\DddFoundation\Application\Check\MarkdownChecks;
use AlexandreBulete\DddFoundation\Application\Check\TranslatedVersion;
use AlexandreBulete\DddFoundation\Application\Check\TranslationChecks;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;

/**
 * A work's checks: a picture to show (its cover), a summary for the lists,
 * a category to be found under, the pictures of its description described,
 * and its translations. Its description may stay empty: a picture can say
 * it all.
 */
final readonly class WorkChecker implements ContentCheckerInterface
{
    public const string KIND = 'portfolio.work';

    public function __construct(
        private WorkRepositoryInterface $works,
        private LocalesInterface $locales,
    ) {}

    public function supports(string $kind): bool
    {
        return $kind === self::KIND;
    }

    public function check(string $kind, array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            $parsed = self::id($id);
            if ($parsed !== null) {
                // The same ULID may be spelled another way: answer under the id as given.
                $asGiven[(string) $parsed] = $id;
            }
        }
        $works = $this->works->findByIds(array_map(WorkId::fromString(...), array_keys($asGiven)));
        $originals = [];
        foreach ($works as $work) {
            $originals[(string) $work->originalId()] = $work->originalId();
        }
        $families = $this->works->versionsOfEach(array_values($originals));
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        $checks = [];
        foreach ($works as $work) {
            $family = array_map(
                static fn (Work $version): TranslatedVersion => new TranslatedVersion((string) $version->id, $version->locale->value(), $version->title, $version->published),
                $families[(string) $work->originalId()] ?? [$work],
            );
            $checks[$asGiven[(string) $work->id]] = [
                ...self::card($work),
                ...TranslationChecks::of((string) $work->id, $family, $locales),
            ];
        }

        return $checks;
    }

    /**
     * @return list<ContentCheck>
     */
    private static function card(Work $work): array
    {
        $count = count($work->images);
        $checks = [
            $count > 0
                ? new ContentCheck('portfolio.images', CheckStatus::Ok, 'portfolio.checks.images_ok', ['%count%' => $count])
                : new ContentCheck('portfolio.images', CheckStatus::Missing, 'portfolio.checks.images_missing'),
            $work->summary !== null
                ? new ContentCheck('portfolio.summary', CheckStatus::Ok, 'portfolio.checks.summary_ok')
                : new ContentCheck('portfolio.summary', CheckStatus::Review, 'portfolio.checks.summary_missing'),
            $work->category !== null
                ? new ContentCheck('portfolio.category', CheckStatus::Ok, 'portfolio.checks.category_ok')
                : new ContentCheck('portfolio.category', CheckStatus::Review, 'portfolio.checks.category_missing'),
        ];
        // The pictures written in the description, if any; its length is free.
        foreach (MarkdownChecks::of($work->description, 0, false) as $check) {
            if ($check->id !== 'text.words') {
                $checks[] = $check;
            }
        }

        return $checks;
    }

    private static function id(string $id): ?WorkId
    {
        try {
            return WorkId::fromString($id);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
