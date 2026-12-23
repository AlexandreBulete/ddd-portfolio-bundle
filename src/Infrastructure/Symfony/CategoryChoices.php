<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * The categories as the back office names them: a work points to the
 * original, and reads the name of the version in its own language, the
 * original's when there is none. Read once per request.
 */
final class CategoryChoices
{
    /** @var array<string, array<string, string>>|null names by original, then by language */
    private ?array $names = null;

    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    /**
     * label => original id, in the categories' order.
     *
     * @return array<string, string>
     */
    public function choices(LocaleVO $locale): array
    {
        $choices = [];
        foreach (array_keys($this->names()) as $original) {
            $name = $this->name(CategoryId::fromString($original), $locale) ?? $original;
            $choices[$name] = $original;
        }

        return $choices;
    }

    public function name(CategoryId $original, LocaleVO $locale): ?string
    {
        $names = $this->names()[(string) $original] ?? null;
        if ($names === null) {
            return null;
        }

        return $names[$locale->value()] ?? $names[''] ?? null;
    }

    /**
     * @return array<string, array<string, string>> '' holds the original's name
     */
    private function names(): array
    {
        if ($this->names !== null) {
            return $this->names;
        }

        $names = [];
        /** @var iterable<Category> $all */
        $all = $this->categories->withoutPagination()->orderBy('position', 'asc');
        foreach ($all as $category) {
            $original = (string) $category->originalId();
            $names[$original][$category->locale->value()] = $category->name;
            if (!$category->isTranslation()) {
                $names[$original][''] = $category->name;
            }
        }

        return $this->names = $names;
    }
}
