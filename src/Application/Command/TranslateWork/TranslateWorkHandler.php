<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\TranslationExistsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\WorkRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class TranslateWorkHandler
{
    public function __construct(
        private WorkRepositoryInterface $works,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(TranslateWorkCommand $command): Work
    {
        $work = $this->works->findById($command->id)
            ?? throw new EntityNotFoundException(Work::class, $command->id);

        if (!$this->locales->isEnabled($command->locale)) {
            throw new UnknownLocaleException($command->locale);
        }
        foreach ($this->works->versionsOf($work->originalId()) as $version) {
            if ($version->locale->equals($command->locale)) {
                throw new TranslationExistsException($command->locale, $version->title);
            }
        }
        // The same address in the other language, the usual case; otherwise the
        // address is changed on the translation, after.
        if ($this->works->findBySlug($work->slug, $command->locale) !== null) {
            throw new SlugAlreadyUsedException($work->slug);
        }

        $translation = $work->translateInto(WorkId::generate(), $command->locale, $this->clock->now());
        $this->works->save($translation);

        return $translation;
    }
}
