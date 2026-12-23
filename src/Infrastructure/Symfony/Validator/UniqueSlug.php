<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * The slug a back-office form will end up with — typed, or derived from the
 * title or name — is not held by another work or category of its language.
 *
 * The use case checks it again (SlugAlreadyUsedException); this is what turns
 * the common case into a form error instead of an error page.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class UniqueSlug extends Constraint
{
    public const string WORK = 'work';
    public const string CATEGORY = 'category';

    public string $message = 'portfolio.slug.taken';

    /**
     * @param self::WORK|self::CATEGORY $kind
     * @param list<string>|null         $groups
     */
    public function __construct(
        public string $kind = self::WORK,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
    }

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
