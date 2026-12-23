<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Validator;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\SlugGeneratorInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class UniqueSlugValidator extends ConstraintValidator
{
    public function __construct(
        private readonly WorkRepositoryInterface $works,
        private readonly CategoryRepositoryInterface $categories,
        private readonly SlugGeneratorInterface $slugger,
        private readonly LocalesInterface $locales,
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueSlug) {
            throw new UnexpectedTypeException($constraint, UniqueSlug::class);
        }
        if (!$value instanceof WorkResource && !$value instanceof CategoryResource) {
            return;
        }

        $typed = $value->slug !== null && trim($value->slug) !== '';
        $source = $typed ? $value->slug : ($value instanceof WorkResource ? $value->title : $value->name);
        if ($source === null || trim($source) === '') {
            return;
        }

        try {
            $slug = $typed ? Slug::fromString($source) : $this->slugger->slugify($source);
        } catch (\InvalidArgumentException) {
            // A malformed slug is the Regex constraint's to report.
            return;
        }

        $locale = $value->locale !== null ? LocaleVO::fromString($value->locale) : $this->locales->default();
        $holder = $value instanceof WorkResource ? $this->works->findBySlug($slug, $locale) : $this->categories->findBySlug($slug, $locale);
        if ($holder === null || ($value->id !== null && $holder->id->value()->equals($value->id))) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ slug }}', $slug->value())
            ->atPath($typed ? 'slug' : ($value instanceof WorkResource ? 'title' : 'name'))
            ->addViolation();
    }
}
