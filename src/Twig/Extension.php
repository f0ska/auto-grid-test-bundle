<?php

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Extension extends AbstractExtension
{
    private const THEMES = [
        'auto-grid' => [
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
                'title' => 'strong mb-2',
                'list' => 'mb-0',
            ],
            'navbar' => [
                'class' => 'navbar navbar-dark navbar-expand-lg bg-dark fixed-top',
                'toggle' => ['data-bs-toggle', 'data-bs-target'],
                'navClass' => 'navbar-nav me-auto mb-2 mb-lg-0',
                'linkClass' => 'nav-link',
                'containerClass' => 'container',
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
            new TwigFunction('agt_asset_hash', $this->getAssetHash(...)),
        ];
    }

    public function getCurrentTheme(): string
    {
        return $this->requestStack->getCurrentRequest()->attributes->get('_theme') ?? 'auto-grid';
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
        $route = $route ?? $request->attributes->get('_route') ?? 'auto_grid_test_basic';
        $targetTheme = $theme ?? $this->getCurrentTheme();

        $routeParams = $request->attributes->get('_route_params', []);
        $routeParams['_theme'] = $targetTheme;
        $routeParams = array_merge($routeParams, $params);

        return $this->generateUrl($route, $routeParams);
    }

    public function isNavActive(string $route): bool
    {
        return $this->requestStack->getCurrentRequest()->attributes->get('_route') === $route;
    }

    public function getAssetHash(string $theme): string
    {
        return substr(md5($theme . date('Y-m-d')), 0, 8);
    }

    private function generateUrl(string $route, array $params): string
    {
        try {
            return $this->urlGenerator->generate($route, $params, UrlGeneratorInterface::ABSOLUTE_PATH);
        } catch (\Exception $e) {
            return '/' . ($params['_theme'] ?? 'auto-grid') . '/';
        }
    }
}
