<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\GalleryInput;
use AlexandreBulete\DddPortfolioBundle\Application\Check\WorkChecker;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Grid\WorkGrid;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\CreateWorkProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\DeleteWorkProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Processor\UpdateWorkProcessor;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Provider\WorkItemProvider;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Form\WorkType;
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
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[AsResource(
    alias: 'portfolio.work',
    section: 'admin',
    formType: WorkType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin/portfolio',
    driver: false,
    operations: [
        new Create(processor: CreateWorkProcessor::class),
        new Update(provider: WorkItemProvider::class, processor: UpdateWorkProcessor::class),
        new Delete(provider: WorkItemProvider::class, processor: DeleteWorkProcessor::class),
        new Index(grid: WorkGrid::class),
    ],
)]
#[UniqueSlug(UniqueSlug::WORK)]
final class WorkResource implements ResourceInterface, AdminRecordInterface, TranslatableResourceInterface, CheckedResourceInterface
{
    /** The content's checks, for the list (filled by the grid provider). */
    public ?ContentChecks $checks = null;

    public function __construct(
        public ?AbstractUid $id = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: Work::TITLE_MAX_LENGTH)]
        public ?string $title = null,
        #[Assert\Regex('/^' . Slug::PATTERN . '$/', message: 'portfolio.slug.format')]
        #[Assert\Length(max: Slug::MAX_LENGTH)]
        public ?string $slug = null,
        #[Assert\Length(max: Work::SUMMARY_MAX_LENGTH)]
        public ?string $summary = null,
        public ?string $description = null,
        #[Assert\Range(min: Work::YEAR_MIN, max: Work::YEAR_MAX)]
        public ?int $year = null,
        /** One fact per line, "label: value". */
        public ?string $facts = null,
        #[Assert\Url(requireTld: true)]
        #[Assert\Length(max: Work::LINK_MAX_LENGTH)]
        public ?string $link = null,
        /** The category's original id, or none. */
        public ?string $category = null,
        /** Its pictures, as the gallery field edits them. */
        public ?GalleryInput $gallery = null,
        #[Assert\PositiveOrZero]
        public ?int $position = null,
        public bool $featured = false,
        public bool $published = false,
        public ?\DateTimeImmutable $updatedAt = null,
        public ?string $locale = null,
        public bool $translation = false,
        public ?string $publicUrl = null,
        /** For the list: the cover's thumbnail, the category's name, a star when featured. */
        public ?string $coverUrl = null,
        public ?string $categoryName = null,
        public ?string $featuredMark = null,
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
        return WorkChecker::KIND;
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
        return $this->title;
    }

    public function adminStatus(): ?StatusBadge
    {
        return $this->id === null ? null : ($this->published ? StatusBadge::success('portfolio.work.status_online') : StatusBadge::neutral('portfolio.work.status_offline'));
    }

    public function adminPublicUrl(): ?string
    {
        return $this->publicUrl;
    }

    /**
     * Each line a fact: the domain would refuse it, here it is an error
     * under the field.
     */
    #[Assert\Callback]
    public function validateFacts(ExecutionContextInterface $context): void
    {
        try {
            $facts = self::parseFacts($this->facts);
        } catch (\InvalidArgumentException $e) {
            $context->buildViolation('portfolio.work.facts_invalid')->setParameter('{{ error }}', $e->getMessage())->atPath('facts')->addViolation();

            return;
        }
        if (count($facts) > Work::FACTS_MAX) {
            $context->buildViolation('portfolio.work.facts_too_many')->setParameter('{{ max }}', (string) Work::FACTS_MAX)->atPath('facts')->addViolation();
        }
    }

    /**
     * "label: value" per line, blank lines skipped.
     *
     * @return list<Fact>
     */
    public static function parseFacts(?string $text): array
    {
        $facts = [];
        $lines = preg_split('/\R/u', (string) $text);
        foreach ($lines === false ? [] : $lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $colon = mb_strpos($line, ':');
            if ($colon === false) {
                throw new \InvalidArgumentException(sprintf('"%s" has no ":" between its label and its value.', trim($line)));
            }
            $facts[] = new Fact(mb_substr($line, 0, $colon), mb_substr($line, $colon + 1));
        }

        return $facts;
    }

    /**
     * @param list<Fact> $facts
     */
    public static function writeFacts(array $facts): string
    {
        return implode("\n", array_map(static fn (Fact $fact): string => $fact->label . ': ' . $fact->value, $facts));
    }

    public static function fromModel(Work $work): self
    {
        return new self(
            id: $work->id->value(),
            title: $work->title,
            slug: $work->slug->value(),
            summary: $work->summary,
            description: $work->description,
            year: $work->year,
            facts: self::writeFacts($work->facts),
            link: $work->link,
            category: $work->category === null ? null : (string) $work->category,
            position: $work->position,
            featured: $work->featured,
            published: $work->published,
            updatedAt: $work->updatedAt,
            locale: $work->locale->value(),
            translation: $work->isTranslation(),
            featuredMark: $work->featured ? '★' : null,
        );
    }
}
