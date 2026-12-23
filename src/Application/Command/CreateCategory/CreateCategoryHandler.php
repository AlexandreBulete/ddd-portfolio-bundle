<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\SlugGeneratorInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class CreateCategoryHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private SlugGeneratorInterface $slugger,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(CreateCategoryCommand $command): Category
    {
        $locale = $command->locale ?? $this->locales->default();
        if (!$this->locales->isEnabled($locale)) {
            throw new UnknownLocaleException($locale);
        }
        $slug = $command->slug ?? $this->slugger->slugify($command->name);
        if ($this->categories->findBySlug($slug, $locale) !== null) {
            throw new SlugAlreadyUsedException($slug);
        }

        $category = Category::create(CategoryId::generate(), $command->name, $slug, $command->description, $locale, $this->categories->nextPosition(), $this->clock->now());
        $this->categories->save($category);

        return $category;
    }
}
