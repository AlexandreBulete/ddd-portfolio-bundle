<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddDoctrineBridge\DoctrineRepository;
use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\ImageId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\CategoryIdType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\ImagesType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\LocaleType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\SlugType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Doctrine\Type\WorkIdType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends DoctrineRepository<Work>
 */
final class DoctrineWorkRepository extends DoctrineRepository implements WorkRepositoryInterface
{
    private const string ALIAS = 'work';

    public function __construct(
        EntityManagerInterface $em,
        private readonly DomainEventPublisherInterface $eventPublisher,
    ) {
        parent::__construct($em, Work::class, self::ALIAS);
    }

    public function save(Work $work): void
    {
        $this->em->wrapInTransaction(function () use ($work): void {
            $this->em->persist($work);
            $this->em->flush();
            $this->eventPublisher->publishAll($work->releaseEvents());
        });
    }

    public function remove(Work $work): void
    {
        $this->em->wrapInTransaction(function () use ($work): void {
            $this->em->remove($work);
            $this->em->flush();
            $this->eventPublisher->publishAll($work->releaseEvents());
        });
    }

    public function findById(IdentifierVO $id): ?Work
    {
        return $this->em->find(Work::class, $id->value());
    }

    public function findBySlug(Slug $slug, LocaleVO $locale): ?Work
    {
        $work = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.slug = :slug')
            ->andWhere('w.locale = :locale')
            ->setParameter('slug', $slug, SlugType::NAME)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->getQuery()
            ->getOneOrNullResult();

        return $work instanceof Work ? $work : null;
    }

    public function published(LocaleVO $locale, ?CategoryId $category = null, bool $featuredOnly = false, ?int $limit = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.published = :published')
            ->andWhere('w.locale = :locale')
            ->setParameter('published', true)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->orderBy('w.position', 'ASC')
            ->addOrderBy('w.createdAt', 'DESC');
        if ($category !== null) {
            $query->andWhere('w.category = :category')->setParameter('category', $category, CategoryIdType::NAME);
        }
        if ($featuredOnly) {
            $query->andWhere('w.featured = :featured')->setParameter('featured', true);
        }
        if ($limit !== null) {
            $query->setMaxResults(max(1, $limit));
        }

        /** @var list<Work> $works */
        $works = $query->getQuery()->getResult();

        return $works;
    }

    public function countPublishedByCategory(LocaleVO $locale): array
    {
        /** @var list<array{category: mixed, works: mixed}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('w.category AS category', 'COUNT(w.id) AS works')
            ->from(Work::class, 'w')
            ->where('w.published = :published')
            ->andWhere('w.locale = :locale')
            ->andWhere('w.category IS NOT NULL')
            ->setParameter('published', true)
            ->setParameter('locale', $locale, LocaleType::NAME)
            ->groupBy('w.category')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $category = $row['category'];
            if ($category instanceof CategoryId) {
                $category = (string) $category;
            }
            if (is_string($category) && is_numeric($row['works'])) {
                // Spelled the way an id prints, whatever the column holds.
                $counts[(string) CategoryId::fromString($category)] = (int) $row['works'];
            }
        }

        return $counts;
    }

    public function countInCategory(CategoryId $category): int
    {
        $count = $this->em->createQueryBuilder()
            ->select('COUNT(w.id)')
            ->from(Work::class, 'w')
            ->where('w.category = :category')
            ->setParameter('category', $category, CategoryIdType::NAME)
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($count) ? (int) $count : 0;
    }

    public function nextPosition(): int
    {
        $last = $this->em->createQueryBuilder()
            ->select('MAX(w.position)')
            ->from(Work::class, 'w')
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($last) ? (int) $last + 1 : 0;
    }

    public function showing(ImageId $image): array
    {
        /** @var list<Work> $candidates */
        $candidates = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.images LIKE :image')
            ->setParameter('image', '%"' . ImagesType::stored($image) . '"%')
            ->getQuery()
            ->getResult();

        // The LIKE narrows; the work itself says.
        return array_values(array_filter($candidates, static fn (Work $work): bool => $work->shows($image)));
    }

    public function versionsOf(WorkId $original): array
    {
        /** @var list<Work> $works */
        $works = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.id = :original')
            ->orWhere('w.translationOf = :original')
            ->setParameter('original', $original, WorkIdType::NAME)
            ->getQuery()
            ->getResult();

        usort($works, self::originalFirst(...));

        return $works;
    }

    public function versionsOfEach(array $originals): array
    {
        if ($originals === []) {
            return [];
        }

        $ids = array_map(static fn (WorkId $id): string => $id->toRfc4122(), $originals);
        /** @var list<Work> $works */
        $works = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.id IN (:ids)')
            ->orWhere('w.translationOf IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        usort($works, self::originalFirst(...));

        $families = [];
        foreach ($works as $work) {
            $families[(string) $work->originalId()][] = $work;
        }

        return $families;
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var list<Work> $found */
        $found = $this->em->createQueryBuilder()
            ->select('w')
            ->from(Work::class, 'w')
            ->where('w.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (WorkId $id): string => $id->toRfc4122(), $ids))
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($found as $work) {
            $byId[(string) $work->id] = $work;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[(string) $id])) {
                $ordered[] = $byId[(string) $id];
            }
        }

        return $ordered;
    }

    /**
     * The original first, then the translations by language.
     */
    private static function originalFirst(Work $a, Work $b): int
    {
        return [$a->isTranslation(), $a->locale->value()] <=> [$b->isTranslation(), $b->locale->value()];
    }
}
