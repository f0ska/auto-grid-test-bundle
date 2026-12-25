<?php

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Extension extends AbstractExtension
{
    private const string TAILWIND_BUTTON = 'inline-flex cursor-pointer items-center justify-center rounded-lg px-3 py-1.5 text-sm font-medium whitespace-nowrap shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600';
    private const string TAILWIND_BADGE = 'inline-flex rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset';

    private const THEMES = [
        'auto-grid-bootstrap' => [
            'label' => 'Bootstrap 5',
            'icon' => 'bootstrap5',
            'css' => [
                ['href' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css'],
            ],
            'js' => [
                ['href' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js'],
            ],
            'infoBlock' => [
                'wrapper' => 'alert alert-secondary border shadow-sm mb-4',
                'title' => 'fw-semibold mb-2',
                'row' => 'row',
                'col' => 'col-md-6',
                'list' => 'mb-0',
            ],
            'classes' => [
                'body' => 'pt-5',
                'page' => 'container mt-5',
                'messages' => 'toast-container position-fixed end-0 p-3',
                'message' => [
                    'success' => 'toast show align-items-center text-bg-success',
                    'danger' => 'toast show align-items-center text-bg-danger',
                ],
                'message_row' => 'd-flex',
                'message_text' => 'toast-body',
                'message_close' => 'btn-close btn-close-white me-2 m-auto',
                'button' => 'btn btn-sm btn-outline-secondary',
                'button_primary' => 'btn btn-sm btn-primary',
                'button_danger' => 'btn btn-sm btn-outline-danger',
                'button_row_primary' => 'btn btn-sm btn-success',
                'button_large' => 'btn btn-outline-secondary',
                'button_large_primary' => 'btn btn-primary',
                'button_back' => 'btn btn-sm btn-outline-secondary mb-4',
                'pills' => 'nav nav-pills',
                'pills_centered' => 'nav nav-pills justify-content-center mb-4',
                'pill_item' => 'nav-item',
                'pill' => 'nav-link',
                'pill_active' => 'nav-link active',
                'choices' => 'd-flex flex-wrap justify-content-between gap-2 mb-4',
                'profile' => 'rounded-4 border bg-white shadow-sm',
                'profile_header' => 'p-4 pb-0',
                'profile_title_row' => 'd-flex flex-wrap align-items-center justify-content-between gap-3',
                'profile_title' => 'h3 mb-1',
                'profile_subtitle' => 'text-muted',
                'profile_buttons' => 'd-flex flex-wrap gap-2',
                'profile_body' => 'p-4',
                'tabs' => 'nav nav-tabs mt-4 mb-0',
                'tab' => 'nav-link',
                'tab_active' => 'nav-link active',
                'tag' => 'badge bg-secondary text-decoration-none',
                'badge' => [
                    'active' => 'badge bg-success',
                    'pending' => 'badge bg-warning text-dark',
                    'inactive' => 'badge bg-secondary',
                    'archived' => 'badge bg-danger',
                ],
                'badge_low' => 'badge text-bg-warning',
                'badge_out' => 'badge text-bg-danger',
                'row_low' => 'table-warning',
                'row_out' => 'table-danger',
                'legend' => 'small',
                'note' => 'text-center text-body-secondary',
                'document' => 'border rounded-3 bg-white p-4',
                'document_title' => 'h4',
                'document_text' => 'mb-0',
                'table_wrapper' => '',
                'table' => 'table',
                'table_head' => '',
                'table_row' => '',
                'table_cell' => '',
                'table_cell_nowrap' => 'text-nowrap',
                'form_title' => 'h5',
                'centered' => 'text-center',
                'photo_cell' => 'rounded',
                'photo_page' => 'img-fluid rounded',
            ],
            // The drop area and the cropper have style sheets of their own.
            'colors' => [
                'surface' => 'var(--bs-tertiary-bg)',
                'border' => 'var(--bs-border-color)',
                'radius' => 'var(--bs-border-radius)',
                'accent' => 'var(--bs-primary)',
                'muted' => 'var(--bs-secondary-color)',
            ],
        ],
        'auto-grid-tailwind' => [
            'label' => 'Tailwind CSS 4',
            'icon' => 'tailwind',
            'css' => [],
            'js' => [
                // Builds the style sheet in the browser; an application builds it with the Tailwind CLI or a bundler.
                ['href' => 'https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.3.5'],
            ],
            'infoBlock' => [
                'wrapper' => 'mb-10 border-l-2 border-indigo-500 pl-5 text-sm text-zinc-600 [&_code]:rounded [&_code]:bg-zinc-200/60 [&_code]:px-1 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-xs [&_code]:text-zinc-800 [&_strong]:font-semibold [&_strong]:text-zinc-900',
                'title' => 'mb-3 text-lg font-medium text-zinc-900',
                'row' => 'grid gap-x-10 gap-y-1.5 md:grid-cols-2',
                'col' => '',
                'list' => 'list-disc space-y-1.5 pl-4 marker:text-zinc-400',
            ],
            'classes' => [
                'body' => 'bg-zinc-50! pt-14 text-zinc-700 antialiased',
                'page' => 'mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10',
                'messages' => 'fixed right-0 z-50 space-y-2 p-4',
                'message' => [
                    'success' => 'rounded-lg bg-emerald-700 text-sm font-medium text-white shadow-lg',
                    'danger' => 'rounded-lg bg-red-700 text-sm font-medium text-white shadow-lg',
                ],
                'message_row' => 'flex items-center',
                'message_text' => 'py-3 pl-4',
                'message_close' => 'm-1.5 size-8 cursor-pointer rounded-md text-lg leading-none before:content-["×"] hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white',
                'button' => self::TAILWIND_BUTTON . ' bg-white text-zinc-700 ring-1 ring-zinc-300 ring-inset hover:bg-zinc-50 hover:text-zinc-900',
                'button_primary' => self::TAILWIND_BUTTON . ' bg-zinc-900 text-white hover:bg-zinc-700',
                'button_danger' => self::TAILWIND_BUTTON . ' bg-white text-red-700 ring-1 ring-red-200 ring-inset hover:bg-red-50',
                'button_row_primary' => self::TAILWIND_BUTTON . ' bg-zinc-900 text-white hover:bg-zinc-700',
                'button_large' => self::TAILWIND_BUTTON . ' bg-white text-zinc-700 ring-1 ring-zinc-300 ring-inset hover:bg-zinc-50 hover:text-zinc-900',
                'button_large_primary' => self::TAILWIND_BUTTON . ' bg-zinc-900 text-white hover:bg-zinc-700',
                'button_back' => self::TAILWIND_BUTTON . ' mb-6 bg-white text-zinc-700 ring-1 ring-zinc-300 ring-inset hover:bg-zinc-50 hover:text-zinc-900',
                'pills' => 'inline-flex rounded-lg bg-zinc-200/60 p-1',
                'pills_centered' => 'mb-6 inline-flex rounded-lg bg-zinc-200/60 p-1',
                'pill_item' => 'flex',
                'pill' => 'rounded-md px-3 py-1 text-sm font-medium text-zinc-600 hover:text-zinc-900 focus-visible:outline-2 focus-visible:outline-indigo-600',
                'pill_active' => 'rounded-md bg-white px-3 py-1 text-sm font-medium text-zinc-900 shadow-xs ring-1 ring-zinc-950/5 focus-visible:outline-2 focus-visible:outline-indigo-600',
                'choices' => 'mb-6 flex flex-wrap justify-between gap-3',
                'profile' => 'rounded-xl bg-white shadow-xs ring-1 ring-zinc-950/10',
                'profile_header' => 'border-b border-zinc-200 px-4 pt-5 sm:px-6',
                'profile_title_row' => 'flex flex-wrap items-center justify-between gap-4',
                'profile_title' => 'text-xl font-semibold tracking-tight text-zinc-900',
                'profile_subtitle' => 'text-sm text-zinc-500',
                'profile_buttons' => 'flex flex-wrap gap-2',
                'profile_body' => 'p-4 sm:p-6',
                'tabs' => 'mt-5 -mb-px flex gap-6',
                'tab' => 'border-b-2 border-transparent pb-3 text-sm font-medium text-zinc-500 hover:border-zinc-300 hover:text-zinc-900 focus-visible:outline-2 focus-visible:outline-indigo-600',
                'tab_active' => 'border-b-2 border-indigo-600 pb-3 text-sm font-medium text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600',
                'tag' => self::TAILWIND_BADGE . ' bg-zinc-100 text-zinc-700 ring-zinc-200 hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200 focus-visible:outline-2 focus-visible:outline-indigo-600',
                'badge' => [
                    'active' => self::TAILWIND_BADGE . ' bg-emerald-50 text-emerald-800 ring-emerald-200',
                    'pending' => self::TAILWIND_BADGE . ' bg-amber-50 text-amber-800 ring-amber-200',
                    'inactive' => self::TAILWIND_BADGE . ' bg-zinc-100 text-zinc-600 ring-zinc-200',
                    'archived' => self::TAILWIND_BADGE . ' bg-red-50 text-red-800 ring-red-200',
                ],
                'badge_low' => self::TAILWIND_BADGE . ' bg-amber-100 text-amber-900 ring-amber-300',
                'badge_out' => self::TAILWIND_BADGE . ' bg-red-100 text-red-900 ring-red-300',
                'row_low' => 'bg-amber-50',
                'row_out' => 'bg-red-50',
                'legend' => 'mt-4 text-sm leading-7 text-zinc-500 *:not-first:ml-3',
                'note' => 'mb-4 text-sm text-zinc-500',
                'document' => 'rounded-xl bg-white p-6 text-sm shadow-xs ring-1 ring-zinc-950/10',
                'document_title' => 'mb-4 text-xl font-semibold tracking-tight text-zinc-900',
                'document_text' => 'mt-4 border-t border-zinc-200 pt-4',
                'table_wrapper' => 'overflow-x-auto rounded-xl bg-white shadow-xs ring-1 ring-zinc-950/10',
                'table' => 'w-full text-left text-sm',
                'table_head' => 'bg-zinc-50 text-zinc-600 [&_th]:px-4 [&_th]:py-3 [&_th]:font-medium',
                'table_row' => 'border-t border-zinc-200',
                'table_cell' => 'px-4 py-3 align-top',
                'table_cell_nowrap' => 'px-4 py-3 align-top font-medium whitespace-nowrap text-zinc-900',
                'form_title' => '',
                'centered' => 'mb-6',
                'photo_cell' => 'max-w-none rounded-md',
                'photo_page' => 'max-w-full rounded-lg',
            ],
            'colors' => [
                'surface' => '#fafafa',
                'border' => '#d4d4d8',
                'radius' => '0.5rem',
                'accent' => '#4f46e5',
                'muted' => '#71717a',
            ],
        ],
    ];

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $urlGenerator
    )
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('agt_current_theme', $this->getCurrentTheme(...)),
            new TwigFunction('agt_theme_list', $this->getThemeList(...)),
            new TwigFunction('agt_theme_config', $this->getThemeConfig(...)),
            new TwigFunction('agt_theme_url', $this->getThemeUrl(...)),
            new TwigFunction('agt_is_nav_active', $this->isNavActive(...)),
        ];
    }

    public function getCurrentTheme(): string
    {
        return $this->requestStack->getCurrentRequest()->attributes->get('_theme') ?? 'auto-grid-bootstrap';
    }

    public function getThemeList(): array
    {
        return self::THEMES;
    }

    public function getThemeConfig(?string $theme = null): ?array
    {
        $theme = $theme ?? $this->getCurrentTheme();
        return self::THEMES[$theme] ?? null;
    }

    public function getThemeUrl(?string $theme = null, ?string $route = null, array $params = []): string
    {
        $request = $this->requestStack->getCurrentRequest();
        // Only a link to the present page keeps the parameters of its route.
        $routeParams = $route === null ? $request->attributes->get('_route_params', []) : [];
        $route = $route ?? $request->attributes->get('_route') ?? 'auto_grid_test_announcements';
        $targetTheme = $theme ?? $this->getCurrentTheme();

        $routeParams['_theme'] = $targetTheme;
        $routeParams = array_merge($routeParams, $params);

        return $this->generateUrl($route, $routeParams);
    }

    /**
     * A subpage has the name of its page as the start of its route name.
     */
    public function isNavActive(string $route): bool
    {
        return str_starts_with($this->requestStack->getCurrentRequest()->attributes->get('_route'), $route);
    }

    private function generateUrl(string $route, array $params): string
    {
        try {
            return $this->urlGenerator->generate($route, $params, UrlGeneratorInterface::ABSOLUTE_PATH);
        } catch (\Exception $e) {
            return '/' . ($params['_theme'] ?? 'auto-grid-bootstrap') . '/';
        }
    }
}
