<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddDoctrineBridge\DoctrineRepository;
use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\CategoryIdType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\SlugType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends DoctrineRepository<Category>
 */
final class DoctrineCategoryRepository extends DoctrineRepository implements CategoryRepositoryInterface
{
    private const string ALIAS = 'category';

    public function __construct(
        EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {
        parent::__construct($em, Category::class, self::ALIAS);
    }

    public function save(Category $category): void
    {
        $this->em->wrapInTransaction(function () use ($category): void {
            $this->em->persist($category);
            $this->em->flush();
            $this->eventPublisher->publishAll($category->releaseEvents());
        });
    }

    public function remove(Category $category): void
    {
        $this->em->wrapInTransaction(function () use ($category): void {
            $this->em->remove($category);
            $this->em->flush();
            $this->eventPublisher->publishAll($category->releaseEvents());
        });
    }

    public function findById(IdentifierVO $id): ?Category
    {
        return $this->em->find(Category::class, $id->value());
    }

    public function findBySlug(Slug $slug, LocaleVO $locale): ?Category
    {
        $category = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.slug = :slug')
            ->andWhere('c.locale = :locale')
            ->setParameter('slug', $slug, SlugType::NAME)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->getQuery()
            ->getOneOrNullResult();

        return $category instanceof Category ? $category : null;
    }

    public function inLocale(LocaleVO $locale): array
    {
        /** @var list<Category> $categories */
        $categories = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.locale = :locale')
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $categories;
    }

    public function nextPosition(): int
    {
        $last = $this->em->createQueryBuilder()
            ->select('MAX(c.position)')
            ->from(Category::class, 'c')
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($last) ? (int) $last + 1 : 0;
    }

    public function versionsOf(CategoryId $original): array
    {
        /** @var list<Category> $categories */
        $categories = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.id = :original')
            ->orWhere('c.translationOf = :original')
            ->setParameter('original', $original, CategoryIdType::NAME)
            ->getQuery()
            ->getResult();

        usort($categories, self::originalFirst(...));

        return $categories;
    }

    public function versionsOfEach(array $originals): array
    {
        if ($originals === []) {
            return [];
        }

        $ids = array_map(static fn (CategoryId $id): string => $id->toRfc4122(), $originals);
        /** @var list<Category> $categories */
        $categories = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.id IN (:ids)')
            ->orWhere('c.translationOf IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        usort($categories, self::originalFirst(...));

        $families = [];
        foreach ($categories as $category) {
            $families[(string) $category->originalId()][] = $category;
        }

        return $families;
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var list<Category> $found */
        $found = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Category::class, 'c')
            ->where('c.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (CategoryId $id): string => $id->toRfc4122(), $ids))
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($found as $category) {
            $byId[(string) $category->id] = $category;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[(string) $id])) {
                $ordered[] = $byId[(string) $id];
            }
        }

        return $ordered;
    }

    private static function originalFirst(Category $a, Category $b): int
    {
        return [$a->isTranslation(), $a->locale->value()] <=> [$b->isTranslation(), $b->locale->value()];
    }
}
