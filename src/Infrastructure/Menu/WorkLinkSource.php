<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Menu;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\LocalizedLinkSourceInterface;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\ResolvedLink;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The works as menu destinations, by id: a work that changes address keeps
 * its links. A work offline is left out of the menus. In a menu of another
 * language, a link leads to the work's version in that language, and is left
 * out while there is none online.
 */
final readonly class WorkLinkSource implements LocalizedLinkSourceInterface
{
    public const string KIND = 'portfolio_work';

    public function __construct(
        private WorkRepositoryInterface $works,
        private PublicPages $publicPages,
        private TranslatorInterface $translator,
    ) {}

    public function kind(): string
    {
        return self::KIND;
    }

    public function label(): string
    {
        return 'portfolio.menu_link.works';
    }

    public function choices(): array
    {
        $choices = [];
        /** @var iterable<Work> $works */
        $works = $this->works->withoutPagination()->filter(['translationOf' => ['type' => 'is_null']])->orderBy('title', 'asc');
        foreach ($works as $work) {
            $label = $work->published ? $work->title : $this->translator->trans('portfolio.menu_link.offline', ['%title%' => $work->title]);
            $choices[$label] = $work->id->toRfc4122();
        }

        return $choices;
    }

    public function resolve(string $reference): ?ResolvedLink
    {
        $work = $this->find($reference);

        return $work instanceof Work ? $this->link($work) : null;
    }

    public function resolveIn(string $reference, LocaleVO $locale): ?ResolvedLink
    {
        $work = $this->find($reference);
        if (!$work instanceof Work) {
            return null;
        }
        foreach ($this->works->versionsOf($work->originalId()) as $version) {
            if ($version->locale->equals($locale)) {
                return $this->link($version);
            }
        }

        return null;
    }

    private function find(string $reference): ?Work
    {
        try {
            return $this->works->findById(WorkId::fromString($reference));
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function link(Work $work): ?ResolvedLink
    {
        if (!$work->published) {
            return null;
        }
        $url = $this->publicPages->url(PublicPages::WORK, $work->slug->value(), $work->locale->value(), category: $work->category);

        return $url === null ? null : new ResolvedLink($work->title, $url);
    }
}
