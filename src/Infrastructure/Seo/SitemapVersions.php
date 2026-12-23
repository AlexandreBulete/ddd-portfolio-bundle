<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Seo;

use AlexandreBulete\DddSeoBundle\Infrastructure\Sitemap\SitemapEntry;

/**
 * Gathers the versions of each record, in every language, then lists each
 * version pointing to the others: one family per original.
 */
final class SitemapVersions
{
    /** @var array<string, list<array{locale: string, reference: string, url: string, lastModified: ?\DateTimeImmutable}>> by original */
    private array $families = [];

    public function add(string $original, string $locale, string $reference, string $url, ?\DateTimeImmutable $lastModified): void
    {
        $this->families[$original][] = ['locale' => $locale, 'reference' => $reference, 'url' => $url, 'lastModified' => $lastModified];
    }

    /**
     * @return list<SitemapEntry>
     */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->families as $versions) {
            $alternates = [];
            foreach ($versions as $version) {
                $alternates[$version['locale']] = $version['url'];
            }
            foreach ($versions as $version) {
                $entries[] = new SitemapEntry($version['reference'], $version['url'], $version['lastModified'], count($versions) > 1 ? $alternates : []);
            }
        }

        return $entries;
    }
}
