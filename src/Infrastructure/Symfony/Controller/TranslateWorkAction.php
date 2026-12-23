<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Command\TranslateWork\TranslateWorkCommand;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\WorkId;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Starts the version of a work in another language, from the edit screen,
 * then opens it: a copy to rewrite.
 */
final readonly class TranslateWorkAction
{
    public const string ROUTE = 'portfolio_admin_work_translate';
    public const string CSRF_ID = 'portfolio_work_translate';

    public function __construct(
        private CommandBusInterface $commandBus,
        private TranslationStarter $starter,
    ) {}

    #[Route(path: '/admin/portfolio/works/{id}/translate/{locale}', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(Request $request, string $id, string $locale): RedirectResponse
    {
        return $this->starter->start($request, self::CSRF_ID, 'portfolio_admin_work_update', $id, $locale, function () use ($id, $locale): string {
            /** @var Work $translation */
            $translation = $this->commandBus->dispatch(new TranslateWorkCommand(WorkId::fromString($id), LocaleVO::fromString($locale)));

            return (string) $translation->id;
        });
    }
}
