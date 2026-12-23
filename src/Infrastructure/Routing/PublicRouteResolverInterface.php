<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing;

use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;

/**
 * Lets the application send some categories' works to other pages than
 * `portfolio.public_routes` (a sketchbook apart from the professional work,
 * say). Optional: without one, every work and category uses the configured
 * routes.
 */
interface PublicRouteResolverInterface
{
    /**
     * The route showing a work filed under this category, or the category
     * itself. Null keeps the configured route.
     *
     * @param PublicPages::WORK|PublicPages::CATEGORY $kind
     * @param CategoryId                              $category the category's original
     */
    public function route(string $kind, CategoryId $category): ?string;
}
