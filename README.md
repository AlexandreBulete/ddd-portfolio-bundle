# ddd-portfolio-bundle

A portfolio as a reusable DDD Bounded Context for Symfony: works (drawings,
paintings, furniture, apps…) with their pictures, facts and categories,
written per language in a Sylius back office, read on the site through public
queries, handed to Claude through MCP tools.

## Installation

```bash
composer require alexandrebulete/ddd-portfolio-bundle
bin/console doctrine:migrations:migrate
```

Flex registers the bundle and imports its back-office routes
(`config/routes/portfolio.yaml`). The `portfolio_work` and
`portfolio_category` tables come with the bundle's own migration. The
pictures live in `alexandrebulete/ddd-media-bundle` (1.2 or later, for its
galleries), a dependency.

## Model

| Aggregate | Holds |
|---|---|
| `Work` | title, slug, summary, description (Markdown), year, facts (ordered "label: value" pairs), external link, category, pictures (ordered media ids), position, featured, online or not, language |
| `Category` | name, slug, description, position, language |

- A work is **mostly pictures**. They are media ids, in order: the first one
  is the cover. The back office edits them with the media library's gallery
  field (upload, describe, reorder, take off). A picture taken off, or the
  pictures of a deleted work, leave the library unless something else shows
  them.
- Its **facts are free**: "Technique: watercolour", "Format: A3",
  "Stack: Symfony". A drawing and an app share one model and differ by their
  facts only.
- A work starts **offline**, last in the order. The site shows the smallest
  position first, the newest first at the same position. "Featured" puts it
  forward (a home page, the top of a list).
- A work is filed under **one category** (or none). A category holding no
  work online in a language is **not shown** in that language: no link leads
  to an empty page.
- **Translated like pages**: each language has its own version, with its own
  slug, online once translated and published. A translation starts as a copy
  of the original (pictures, facts, category and place included). Works point
  to a category's original; each language shows its own version of it. An
  original is deleted after its translations; a category, once no work is
  filed under it.

## Use cases

Commands: `CreateWork`, `RewriteWork`, `ChangeWorkSlug`, `CategorizeWork`,
`ChangeWorkImages`, `MoveWork`, `FeatureWork`, `PublishWork`,
`UnpublishWork`, `TranslateWork`, `DeleteWork`; `CreateCategory`,
`RewriteCategory`, `ChangeCategorySlug`, `MoveCategory`, `TranslateCategory`,
`DeleteCategory`.

Queries for the back office: `FindWorks`, `FindWork`, `FindWorkVersions`,
`FindVersionsOfWorks`, `FindCategories`, `FindCategory`,
`FindCategoryVersions`, `FindVersionsOfCategories`.

Public queries (`#[PublicAccess]`), for the site:

| Query | Gives |
|---|---|
| `FindPublishedWorks(locale, category, featuredOnly, limit)` | the works online in a language, in order; of a category (any of its versions), featured only, at most a number |
| `FindPublishedWork(slug, locale)` | one work online by its address, or `WorkNotFoundException` |
| `FindPublishedWorkVersions(id)` | its versions online, for a language switcher |
| `FindPublishedCategories(locale)` | the categories holding a work online, with how many (`PublishedCategory`) |
| `FindPublishedCategory(slug, locale)` | one of them by its address, or `CategoryNotFoundException` |

Permissions follow the skeleton's convention: `portfolio.create_work`,
`portfolio.publish_work`, `portfolio.find_categories`…

Content checks (`portfolio.work`, `portfolio.category`): a picture to show,
a summary, a category, the pictures of the description described, the
translations.

## Showing them

The public pages (list, category, work) belong to the site's theme: with
`alexandrebulete/ddd-site-bundle`, they come with it. Elsewhere, ask the
public queries and print the pictures with the media library:

```twig
{% for picture in media_list(work.images) %}
    <img src="{{ media_url(picture, 'work_large') }}" alt="{{ picture.alt }}">
{% endfor %}
```

`work.description|work_markdown` renders the description: raw HTML is
escaped and unsafe links are dropped, so it prints as is.

Tell the bundle where a work and a category live, so that the back office,
the sitemap and the menus link to them:

```yaml
portfolio:
    public_routes:
        work: site_portfolio_work         # takes a "slug"
        category: site_portfolio_category # takes a "slug"
```

Some categories may live on other pages (a sketchbook kept apart from the
professional work): implement `PublicRouteResolverInterface` and alias it.
For a work it gets the work's category, for a category its original; it
returns another route taking a `slug`, or null to keep `public_routes`.

## Back office

"Portfolio" in the Sylius admin menu, with "Works" and "Categories"
(`/admin/portfolio/…`). The works' list shows the order, the cover, the
category, the year, the featured ones, the languages and their checks. The
form holds the card, the gallery, the facts (one per line), and in its side
column the publication, the category, the order, the address and the
translations.

## Other bundles

Each loads only when the bundle is there:

- **`ddd-mcp-bundle`**: `list_works`, `get_work`, `work_checks`,
  `create_work`, `write_work`, `place_work`, `translate_work`,
  `publish_work`, `unpublish_work`; `list_work_categories`,
  `create_work_category`, `write_work_category`, `translate_work_category`.
  Changing a work online needs the publishing permission. Pictures are added
  in the back office.
- **`ddd-seo-bundle`**: two kinds of pages, `portfolio_work` and
  `portfolio_category`, with a SEO block on their forms, SEO checks, SEO
  through MCP for the works, and their sitemap entries (once
  `public_routes` are set).
- **`ddd-menu-bundle`**: works and categories as destinations of a menu
  link, following the menu's language; left out while offline or empty.
- **`ddd-media-bundle`** (required): a picture a work shows cannot be deleted
  from the library.

## Configuration

```yaml
portfolio:
    admin:
        enabled: true # false for a headless deployment
    public_routes:
        work: ~
        category: ~
```
