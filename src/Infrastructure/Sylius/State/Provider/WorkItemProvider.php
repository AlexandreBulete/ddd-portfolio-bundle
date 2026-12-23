<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Gallery\Galleries;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWork\FindWorkQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindWorkVersions\FindWorkVersionsQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

final readonly class WorkItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private Galleries $galleries,
        private PublicPages $publicPages,
        private LocalesInterface $locales,
    ) {}

    public function provide(Operation $operation, Context $context): ?WorkResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Work $work */
        $work = $this->queryBus->ask(new FindWorkQuery(WorkId::fromString($id)));

        $resource = WorkResource::fromModel($work);
        $resource->gallery = $this->galleries->input($work->images);
        if ($work->published) {
            $resource->publicUrl = $this->publicPages->url(PublicPages::WORK, $work->slug->value(), $work->locale->value(), category: $work->category);
        }
        if ($this->locales->isMultilingual()) {
            /** @var list<Work> $versions */
            $versions = $this->queryBus->ask(new FindWorkVersionsQuery($work->id));
            $present = [];
            foreach ($versions as $version) {
                $present[] = $version->locale->value();
                $resource->versions[] = new TranslationVersion((string) $version->id, $version->locale->value(), $version->title, $version->published, $version->id->equals($work->id));
            }
            foreach ($this->locales->enabled() as $locale) {
                if (!in_array($locale->value(), $present, true)) {
                    $resource->missingLocales[] = $locale->value();
                }
            }
        }

        return $resource;
    }
}
