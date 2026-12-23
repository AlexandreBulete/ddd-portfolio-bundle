<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Symfony\Controller\TranslateCategoryAction;
use AlexandreBulete\DddSyliusBundle\Form\Type\TranslationsType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CategoryType extends AbstractType
{
    public function __construct(
        private readonly LocalesInterface $locales,
        private readonly PublicPages $publicPages,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = $options['data'] ?? null;
        $locale = $data instanceof CategoryResource ? $data->locale : null;
        $builder
            ->add('name', TextType::class, ['label' => 'portfolio.category.name', 'section' => 'category'])
            ->add('description', TextareaType::class, ['label' => 'portfolio.category.description', 'help' => 'portfolio.category.description_help', 'required' => false, 'attr' => ['rows' => 4], 'section' => 'category'])
            ->add('position', IntegerType::class, ['label' => 'portfolio.category.position', 'help' => 'portfolio.category.position_help', 'required' => false, 'section' => 'category'])
            ->add('slug', TextType::class, [
                'label' => 'portfolio.slug.label',
                'label_attr' => ['class' => 'visually-hidden'],
                'help' => 'portfolio.slug.help',
                'required' => false,
                'prefix' => $this->publicPages->prefix(PublicPages::CATEGORY, $locale),
                'section' => 'address',
            ]);
        if ($this->locales->isMultilingual()) {
            $builder->add('versions', TranslationsType::class, [
                'section' => 'translations',
                'edit_route' => 'portfolio_admin_category_update',
                'translate_route' => TranslateCategoryAction::ROUTE,
                'csrf_id' => TranslateCategoryAction::CSRF_ID,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CategoryResource::class,
            'sections' => [
                'category' => ['label' => 'portfolio.section.category'],
                'address' => ['label' => 'portfolio.section.address', 'column' => 'side'],
                'translations' => ['label' => 'portfolio.section.translations', 'column' => 'side'],
            ],
        ]);
    }
}
