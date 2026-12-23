<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Form\Type\MediaGalleryType;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\WorkResource;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\CategoryChoices;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Controller\TranslateWorkAction;
use AlexandreBulete\DddSyliusBundle\Form\Type\TranslationsType;
use AlexandreBulete\DddSymfonyBundle\Form\Type\MarkdownType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkType extends AbstractType
{
    public function __construct(
        private readonly CategoryChoices $categories,
        private readonly LocalesInterface $locales,
        private readonly PublicPages $publicPages,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = $options['data'] ?? null;
        $locale = $data instanceof WorkResource && $data->locale !== null ? $data->locale : null;
        $builder
            ->add('title', TextType::class, ['label' => 'portfolio.work.title', 'section' => 'content'])
            ->add('summary', TextareaType::class, ['label' => 'portfolio.work.summary', 'help' => 'portfolio.work.summary_help', 'required' => false, 'attr' => ['rows' => 3], 'section' => 'content'])
            ->add('gallery', MediaGalleryType::class, ['label' => false, 'section' => 'images'])
            ->add('description', MarkdownType::class, ['label' => 'portfolio.work.description', 'help' => 'portfolio.work.description_help', 'required' => false, 'attr' => ['rows' => 14], 'section' => 'content'])
            ->add('year', IntegerType::class, ['label' => 'portfolio.work.year', 'required' => false, 'section' => 'facts'])
            ->add('facts', TextareaType::class, ['label' => 'portfolio.work.facts', 'help' => 'portfolio.work.facts_help', 'required' => false, 'attr' => ['rows' => 5], 'section' => 'facts'])
            ->add('link', UrlType::class, ['label' => 'portfolio.work.link', 'help' => 'portfolio.work.link_help', 'required' => false, 'default_protocol' => 'https', 'section' => 'facts'])
            ->add('published', CheckboxType::class, ['label' => 'portfolio.work.published', 'help' => 'portfolio.work.published_help', 'required' => false, 'switch' => true, 'section' => 'publication'])
            ->add('featured', CheckboxType::class, ['label' => 'portfolio.work.featured', 'help' => 'portfolio.work.featured_help', 'required' => false, 'switch' => true, 'section' => 'publication'])
            ->add('category', ChoiceType::class, [
                'label' => 'portfolio.work.category',
                'required' => false,
                'placeholder' => 'portfolio.work.category_none',
                'choices' => $this->categories->choices($locale === null ? $this->locales->default() : LocaleVO::fromString($locale)),
                'choice_translation_domain' => false,
                'section' => 'publication',
            ])
            ->add('position', IntegerType::class, ['label' => 'portfolio.work.position', 'help' => 'portfolio.work.position_help', 'required' => false, 'section' => 'publication'])
            ->add('slug', TextType::class, [
                'label' => 'portfolio.slug.label',
                'label_attr' => ['class' => 'visually-hidden'],
                'help' => 'portfolio.slug.help',
                'required' => false,
                'prefix' => $this->publicPages->prefix(PublicPages::WORK, $locale, $data instanceof WorkResource && $data->category !== null ? CategoryId::fromString($data->category) : null),
                'section' => 'address',
            ]);
        if ($this->locales->isMultilingual()) {
            $builder->add('versions', TranslationsType::class, [
                'section' => 'translations',
                'edit_route' => 'portfolio_admin_work_update',
                'translate_route' => TranslateWorkAction::ROUTE,
                'csrf_id' => TranslateWorkAction::CSRF_ID,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WorkResource::class,
            'sections' => [
                'content' => ['label' => 'portfolio.section.content'],
                'images' => ['label' => 'portfolio.section.images'],
                'facts' => ['label' => 'portfolio.section.facts'],
                'publication' => ['label' => 'portfolio.section.publication', 'column' => 'side'],
                'address' => ['label' => 'portfolio.section.address', 'column' => 'side'],
                'translations' => ['label' => 'portfolio.section.translations', 'column' => 'side'],
            ],
        ]);
    }
}
