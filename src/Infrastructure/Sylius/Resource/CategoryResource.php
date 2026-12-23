<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddPortfolioBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid\CategoryGrid;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\CreateCategoryProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\DeleteCategoryProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\UpdateCategoryProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Provider\CategoryItemProvider;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Form\CategoryType;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Validator\UniqueSlug;
use AlexandreBulete\DddSyliusBundle\Admin\Check\CheckedResourceInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\AdminRecordInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\StatusBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslatableResourceInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Component\Validator\Constraints as Assert;

#[AsResource(
    alias: 'portfolio.category',
    section: 'admin',
    formType: CategoryType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin/portfolio',
    driver: false,
    operations: [
        new Create(processor: CreateCategoryProcessor::class),
        new Update(provider: CategoryItemProvider::class, processor: UpdateCategoryProcessor::class),
        new Delete(provider: CategoryItemProvider::class, processor: DeleteCategoryProcessor::class),
        new Index(grid: CategoryGrid::class),
    ],
)]
#[UniqueSlug(UniqueSlug::CATEGORY)]
final class CategoryResource implements ResourceInterface, AdminRecordInterface, TranslatableResourceInterface, CheckedResourceInterface
{
    /** The content's checks, for the list (filled by the grid provider). */
    public ?ContentChecks $checks = null;

    public function __construct(
        public ?AbstractUid $id = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: Category::NAME_MAX_LENGTH)]
        public ?string $name = null,
        #[Assert\Regex('/^' . Slug::PATTERN . '$/', message: 'portfolio.slug.format')]
        #[Assert\Length(max: Slug::MAX_LENGTH)]
        public ?string $slug = null,
        #[Assert\Length(max: Category::DESCRIPTION_MAX_LENGTH)]
        public ?string $description = null,
        #[Assert\PositiveOrZero]
        public ?int $position = null,
        public ?string $locale = null,
        public ?string $publicUrl = null,
        /** @var list<TranslationVersion> */
        public array $versions = [],
        /** @var list<string> */
        public array $missingLocales = [],
        /** @var list<TranslationBadge> */
        public array $translations = [],
    ) {}

    public function getId(): ?AbstractUid
    {
        return $this->id;
    }

    public function checkKind(): string
    {
        return CategoryChecker::KIND;
    }

    public function checkId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationSubjectId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationVersions(): array
    {
        return $this->versions;
    }

    public function missingLocales(): array
    {
        return $this->missingLocales;
    }

    public function adminLabel(): ?string
    {
        return $this->name;
    }

    public function adminStatus(): ?StatusBadge
    {
        return null;
    }

    public function adminPublicUrl(): ?string
    {
        return $this->publicUrl;
    }

    public static function fromModel(Category $category): self
    {
        return new self(
            id: $category->id->value(),
            name: $category->name,
            slug: $category->slug->value(),
            description: $category->description,
            position: $category->position,
            locale: $category->locale->value(),
        );
    }
}
