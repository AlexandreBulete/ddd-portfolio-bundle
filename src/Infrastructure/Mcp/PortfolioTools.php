<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Mcp;

use AlexandreBulete\DddMcpBundle\Tool\Addresses;
use AlexandreBulete\DddMcpBundle\Tool\Checks;
use AlexandreBulete\DddMcpBundle\Tool\LiveText;
use AlexandreBulete\DddMcpBundle\Tool\Locales;
use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;
use AlexandreBulete\DddMcpBundle\Tool\UseCases;
use AlexandreBulete\DddPortfolioBundle\Application\Check\WorkChecker;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CategorizeWork\CategorizeWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeCategorySlug\ChangeCategorySlugCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\ChangeWorkSlug\ChangeWorkSlugCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateCategory\CreateCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\CreateWork\CreateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\FeatureWork\FeatureWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveCategory\MoveCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\MoveWork\MoveWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\PublishWork\PublishWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteCategory\RewriteCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\RewriteWork\RewriteWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateCategory\TranslateCategoryCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork\TranslateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Command\UnpublishWork\UnpublishWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategories\FindCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategory\FindCategoryQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindCategoryVersions\FindCategoryVersionsQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork\FindWorkQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorks\FindWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorkVersions\FindWorkVersionsQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Fact;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

/**
 * The portfolio, as an MCP client sees it: works and their categories,
 * through this bundle's use cases. Loaded only when ddd-mcp-bundle is
 * installed.
 */
final readonly class PortfolioTools implements ToolsInstructions
{
    public static function instructions(): string
    {
        return 'Portfolio: works (list_works, get_work, create_work, write_work, place_work, translate_work, publish_work, unpublish_work, work_checks) are things made and shown (drawings, paintings, apps…), filed under work categories (list_work_categories, create_work_category, write_work_category, translate_work_category). A work\'s pictures are added in the back office; describe only what the author tells you, never invent a technique, a date or a client. Run work_checks before handing a work back.';
    }

    private const int PAGE_SIZE = 50;

    public function __construct(
        private UseCases $useCases,
        private Locales $locales,
        private Checks $checks,
        private LiveText $liveText,
    ) {
    }

    /**
     * Lists the works, online or not, in the portfolio's order (smallest position first).
     * "total" counts every matching work; "hasMore" says whether a next page of results exists.
     *
     * @param string|null $locale an enabled language code to list only that language's works
     * @param int         $page   the page of results, 50 each, from 1
     *
     * @return array{page: int, lastPage: int, total: int, hasMore: bool, works: list<array<string, mixed>>}
     */
    #[McpTool(name: 'list_works', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function listWorks(?string $locale = null, int $page = 1): array
    {
        $page = max(1, $page);
        $found = $this->useCases->ask(new FindWorksQuery(
            page: $page,
            itemsPerPage: self::PAGE_SIZE,
            criteria: null !== $locale && '' !== $locale ? ['locale' => $this->locales->enabled($locale)->value()] : [],
            withSorting: ['position' => 'asc', 'createdAt' => 'desc'],
        ));
        $paginator = $found->paginator();
        /** @var list<Work> $works */
        $works = iterator_to_array($found, false);
        $lastPage = max(1, $paginator?->getLastPage() ?? 1);

        return [
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $paginator?->getTotalItems() ?? \count($works),
            'hasMore' => $page < $lastPage,
            'works' => array_map(static fn (Work $work): array => [
                'id' => (string) $work->id,
                'locale' => $work->locale->value(),
                'original' => null !== $work->translationOf ? (string) $work->translationOf : null,
                'title' => $work->title,
                'slug' => $work->slug->value(),
                'category' => null !== $work->category ? (string) $work->category : null,
                'year' => $work->year,
                'images' => \count($work->images),
                'position' => $work->position,
                'featured' => $work->featured,
                'online' => $work->published,
            ], $works),
        ];
    }

    /**
     * Reads one work in full: its card (title, summary, description in Markdown, year, facts, link), its category, how many pictures it shows, and its versions in the other languages.
     *
     * @param string $id the work's id, as list_works gives it
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get_work', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function getWork(string $id): array
    {
        $work = $this->useCases->ask(new FindWorkQuery(self::workId($id)));
        $versions = $this->useCases->ask(new FindWorkVersionsQuery($work->id));

        return [
            'id' => (string) $work->id,
            'locale' => $work->locale->value(),
            'original' => null !== $work->translationOf ? (string) $work->translationOf : null,
            'title' => $work->title,
            'slug' => $work->slug->value(),
            'summary' => $work->summary,
            'description' => $work->description,
            'year' => $work->year,
            'facts' => array_map(static fn (Fact $fact): array => ['label' => $fact->label, 'value' => $fact->value], $work->facts),
            'link' => $work->link,
            'category' => null !== $work->category ? (string) $work->category : null,
            'images' => \count($work->images),
            'position' => $work->position,
            'featured' => $work->featured,
            'online' => $work->published,
            'updatedAt' => $work->updatedAt->format(\DATE_ATOM),
            'versions' => array_map(static fn (Work $version): array => [
                'id' => (string) $version->id,
                'locale' => $version->locale->value(),
                'title' => $version->title,
                'online' => $version->published,
            ], $versions),
        ];
    }

    /**
     * The content checks of a work, as the back office shows them: what is fine ("ok"), what to look at ("review"), what is missing ("missing").
     *
     * @param string $id the work's id
     *
     * @return array{status: string, passed: int, total: int, checks: list<array{id: string, status: string, message: string}>}
     */
    #[McpTool(name: 'work_checks', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function workChecks(string $id): array
    {
        return $this->checks->of(WorkChecker::KIND, self::workId($id)->toRfc4122());
    }

    /**
     * Starts a work, offline and last in the portfolio's order: write_work fills its card, the back office adds its pictures, publish_work puts it online. Its address is derived from the title.
     *
     * @param string      $title    the work's title
     * @param string|null $category a work category's id (list_work_categories)
     * @param string|null $locale   an enabled language code; the site's default language when left out
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'create_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function createWork(string $title, ?string $category = null, ?string $locale = null): array
    {
        $work = $this->useCases->dispatch(new CreateWorkCommand(
            $title,
            null,
            null !== $locale && '' !== $locale ? $this->locales->enabled($locale) : null,
            null !== $category && '' !== $category ? self::categoryId($category) : null,
        ));

        return $this->getWork((string) $work->id);
    }

    /**
     * Writes a work's card, address and/or category. Each field left out (null) keeps its current value; an empty string (or year 0, or an empty list of facts) removes it.
     * An online work is live: changing it needs the publishing permission.
     *
     * @param string                                   $id          the work's id
     * @param string|null                              $title       the work's title
     * @param string|null                              $summary     one or two sentences, shown in the lists (500 characters at most)
     * @param string|null                              $description the longer text, in Markdown
     * @param int|null                                 $year        the year it was made
     * @param list<array{label: string, value: string}>|null $facts free facts in the order shown, e.g. [{"label": "Technique", "value": "Watercolour"}]; replaces them all
     * @param string|null                              $link        an http(s) address to see more (the app, the shop…)
     * @param string|null                              $slug        the address's last part: lowercase letters and digits separated by hyphens, unique per language
     * @param string|null                              $category    a work category's id; "" files it under none
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'write_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function writeWork(string $id, ?string $title = null, ?string $summary = null, ?string $description = null, ?int $year = null, ?array $facts = null, ?string $link = null, ?string $slug = null, ?string $category = null): array
    {
        if (null === $title && null === $summary && null === $description && null === $year && null === $facts && null === $link && null === $slug && null === $category) {
            throw new ToolCallException('Nothing to write: give at least one field.');
        }
        $work = $this->useCases->ask(new FindWorkQuery(self::workId($id)));
        $this->liveText->guard($work->published, 'portfolio.publish_work', 'work');

        if (null !== $title || null !== $summary || null !== $description || null !== $year || null !== $facts || null !== $link) {
            $this->useCases->dispatch(new RewriteWorkCommand(
                $work->id,
                $title ?? $work->title,
                $summary ?? $work->summary,
                $description ?? $work->description,
                null === $year ? $work->year : (0 === $year ? null : $year),
                null === $facts ? $work->facts : self::facts($facts),
                $link ?? $work->link,
            ));
        }
        if (null !== $slug && $slug !== $work->slug->value()) {
            $this->useCases->dispatch(new ChangeWorkSlugCommand($work->id, Addresses::slug(Slug::class, $slug)));
        }
        if (null !== $category) {
            $this->useCases->dispatch(new CategorizeWorkCommand($work->id, '' === $category ? null : self::categoryId($category)));
        }

        return $this->getWork((string) $work->id);
    }

    /**
     * Places a work in the portfolio: its position (the smallest shows first) and/or whether it is featured (put forward on the site).
     *
     * @param string    $id       the work's id
     * @param int|null  $position 0 or more
     * @param bool|null $featured true to put it forward, false to stop
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'place_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function placeWork(string $id, ?int $position = null, ?bool $featured = null): array
    {
        if (null === $position && null === $featured) {
            throw new ToolCallException('Nothing to change: give position and/or featured.');
        }
        $workId = self::workId($id);
        if (null !== $position) {
            $this->useCases->dispatch(new MoveWorkCommand($workId, $position));
        }
        if (null !== $featured) {
            $this->useCases->dispatch(new FeatureWorkCommand($workId, $featured));
        }

        return $this->getWork($id);
    }

    /**
     * Starts a work in another language: an offline copy of the original (pictures, facts and category kept), to rewrite with write_work.
     * One version per language; the language must be enabled on the site. It keeps the original's address unless "slug" gives its own, in that language.
     *
     * @param string      $id     the id of the work to translate (the original or any of its versions)
     * @param string      $locale the language to translate into
     * @param string|null $slug   the translation's address, in its language
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'translate_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function translateWork(string $id, string $locale, ?string $slug = null): array
    {
        $original = $this->useCases->ask(new FindWorkQuery(self::workId($id)));
        $address = null === $slug ? null : Addresses::slug(Slug::class, $slug);
        $translation = $this->useCases->dispatch(new TranslateWorkCommand($original->originalId(), $this->locales->enabled($locale)));
        if (null !== $address && !$address->equals($translation->slug)) {
            $this->useCases->dispatch(new ChangeWorkSlugCommand($translation->id, $address));
        }

        return $this->getWork((string) $translation->id);
    }

    /**
     * Puts a work online, in its language. Needs the publishing permission. Run work_checks first: the result carries them.
     *
     * @param string $id the work's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'publish_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function publishWork(string $id): array
    {
        $this->useCases->dispatch(new PublishWorkCommand(self::workId($id)));

        return $this->getWork($id) + ['checks' => $this->workChecks($id)];
    }

    /**
     * Takes a work offline. Needs the unpublishing permission.
     *
     * @param string $id the work's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'unpublish_work', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false))]
    public function unpublishWork(string $id): array
    {
        $this->useCases->dispatch(new UnpublishWorkCommand(self::workId($id)));

        return $this->getWork($id);
    }

    /**
     * Lists the work categories (drawing, painting, code…), in their order, with their versions in the other languages. The site shows a category once it holds a work online.
     *
     * @param string|null $locale an enabled language code to list only that language's categories
     *
     * @return array{categories: list<array<string, mixed>>}
     */
    #[McpTool(name: 'list_work_categories', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function listCategories(?string $locale = null): array
    {
        $found = $this->useCases->ask(new FindCategoriesQuery(
            criteria: null !== $locale && '' !== $locale ? ['locale' => $this->locales->enabled($locale)->value()] : [],
            withSorting: ['position' => 'asc', 'name' => 'asc'],
        ));
        /** @var list<Category> $categories */
        $categories = iterator_to_array($found, false);

        return ['categories' => array_map(self::describeCategory(...), $categories)];
    }

    /**
     * Creates a work category, last in their order. Its address is derived from its name.
     *
     * @param string      $name        the category's name, as the site shows it
     * @param string|null $description a sentence or two about it
     * @param string|null $locale      an enabled language code; the site's default language when left out
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'create_work_category', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function createCategory(string $name, ?string $description = null, ?string $locale = null): array
    {
        $category = $this->useCases->dispatch(new CreateCategoryCommand(
            $name,
            null,
            $description,
            null !== $locale && '' !== $locale ? $this->locales->enabled($locale) : null,
        ));

        return $this->category((string) $category->id);
    }

    /**
     * Renames, describes, moves and/or readdresses a work category. Each field left out (null) keeps its current value; an empty description removes it.
     *
     * @param string      $id          the category's id
     * @param string|null $name        its name
     * @param string|null $description a sentence or two about it
     * @param string|null $slug        the address's last part, unique per language
     * @param int|null    $position    its place among the others: the smallest first
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'write_work_category', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function writeCategory(string $id, ?string $name = null, ?string $description = null, ?string $slug = null, ?int $position = null): array
    {
        if (null === $name && null === $description && null === $slug && null === $position) {
            throw new ToolCallException('Nothing to write: give at least one of name, description, slug, position.');
        }
        $category = $this->useCases->ask(new FindCategoryQuery(self::categoryId($id)));
        if (null !== $name || null !== $description) {
            $this->useCases->dispatch(new RewriteCategoryCommand($category->id, $name ?? $category->name, $description ?? $category->description));
        }
        if (null !== $slug && $slug !== $category->slug->value()) {
            $this->useCases->dispatch(new ChangeCategorySlugCommand($category->id, Addresses::slug(Slug::class, $slug)));
        }
        if (null !== $position) {
            $this->useCases->dispatch(new MoveCategoryCommand($category->id, $position));
        }

        return $this->category((string) $category->id);
    }

    /**
     * Starts a work category in another language: a copy to rename with write_work_category. One version per language.
     *
     * @param string      $id     the id of the category to translate (the original or any of its versions)
     * @param string      $locale the language to translate into
     * @param string|null $slug   the translation's address, in its language
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'translate_work_category', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function translateCategory(string $id, string $locale, ?string $slug = null): array
    {
        $original = $this->useCases->ask(new FindCategoryQuery(self::categoryId($id)));
        $address = null === $slug ? null : Addresses::slug(Slug::class, $slug);
        $translation = $this->useCases->dispatch(new TranslateCategoryCommand($original->originalId(), $this->locales->enabled($locale)));
        if (null !== $address && !$address->equals($translation->slug)) {
            $this->useCases->dispatch(new ChangeCategorySlugCommand($translation->id, $address));
        }

        return $this->category((string) $translation->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function category(string $id): array
    {
        $category = $this->useCases->ask(new FindCategoryQuery(self::categoryId($id)));
        $versions = $this->useCases->ask(new FindCategoryVersionsQuery($category->id));

        return self::describeCategory($category) + [
            'versions' => array_map(static fn (Category $version): array => [
                'id' => (string) $version->id,
                'locale' => $version->locale->value(),
                'name' => $version->name,
            ], $versions),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function describeCategory(Category $category): array
    {
        return [
            'id' => (string) $category->id,
            'locale' => $category->locale->value(),
            'original' => null !== $category->translationOf ? (string) $category->translationOf : null,
            'name' => $category->name,
            'slug' => $category->slug->value(),
            'description' => $category->description,
            'position' => $category->position,
        ];
    }

    /**
     * @param array<mixed> $facts
     *
     * @return list<Fact>
     */
    private static function facts(array $facts): array
    {
        $parsed = [];
        foreach ($facts as $fact) {
            if (!\is_array($fact) || !\is_string($fact['label'] ?? null) || !\is_string($fact['value'] ?? null)) {
                throw new ToolCallException('Each fact is {"label": "…", "value": "…"}.');
            }
            try {
                $parsed[] = new Fact($fact['label'], $fact['value']);
            } catch (\InvalidArgumentException $e) {
                throw new ToolCallException(\sprintf('Refused: %s', $e->getMessage()), 0, $e);
            }
        }

        return $parsed;
    }

    private static function workId(string $id): WorkId
    {
        try {
            return WorkId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw new ToolCallException(\sprintf('"%s" is not a work id: take one from list_works.', $id));
        }
    }

    private static function categoryId(string $id): CategoryId
    {
        try {
            return CategoryId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw new ToolCallException(\sprintf('"%s" is not a work category id: take one from list_work_categories.', $id));
        }
    }
}
