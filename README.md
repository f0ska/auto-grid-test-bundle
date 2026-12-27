# AutoGridTestBundle: Demo & Functional Test Suite

This bundle provides a collection of practical examples and a comprehensive functional test suite for the [AutoGridBundle](https://github.com/f0ska/auto-grid-bundle) 3.0.

## Requirements

*   **PHP 8.4+** with the extensions `gd` (JPEG and WebP support) and `exif`
*   **Symfony 7.4 LTS or 8.x** with [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html)

## Demo Pages

| Page | Shows |
|---|---|
| Announcements | an entity without any attribute of the bundle |
| Field types | cells, forms and filters of the Doctrine types |
| Blog | several grids on one page, associations, virtual columns, filter links; embedded grids on the page of an author |
| Employees | access denied by default, permissions by role, fieldsets, advanced filter in a modal |
| Clients | labels, positions, prefixes, column classes, search with a field selector, inline advanced filter, own templates and view service |
| Orders | UUID identifier, mass actions, exports, row rules by voter, custom action, action routes, association search |
| Photo contest | own form types, upload and cropping, own search service, events, initial filter |
| Stock | fixed query, column presets by `CustomizeEvent`, own filter condition, templates before and after the grid |

Every page exists in both themes: Bootstrap 5 below `/auto-grid-bootstrap` and Tailwind CSS below `/auto-grid-tailwind`.

---

## Quick Setup

To run the demo application or execute the test suite, follow these steps:

1.  **Update Database Schema**:
    ```shell
    php bin/console doctrine:schema:update --force
    ```

2.  **Load Test Data (Fixtures)**:
    ```shell
    php bin/console doctrine:fixtures:load --append
    ```

3.  **Register Routes**:
    Include the demo routes in your project's `./config/routes.yaml`:
    ```yaml
    f0ska_auto_grid_test:
        resource: '@F0skaAutoGridTestBundle/config/routes.yaml'
    ```

4.  **Check the Frontend**:
    The demo needs [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) with an `app` entry that starts Stimulus. The Symfony Flex recipes of `symfony/asset-mapper` and `symfony/stimulus-bundle` set it up. See [Setup without Symfony Flex](#setup-without-symfony-flex) if your application does not use Flex.

5.  **Access Demos**:
    Open `/auto-grid-bootstrap` in your browser. The first page shows announcements, and the navigation leads to the other pages and to the other theme.

6.  **Run Tests**:
    ```shell
    composer test
    ```

---

## Setup without Symfony Flex

The Photo contest page uploads and crops pictures with two Symfony UX packages. Add their entries by hand:

1.  `config/bundles.php`:
    ```php
    Symfony\UX\Cropperjs\CropperjsBundle::class => ['all' => true],
    Symfony\UX\Dropzone\DropzoneBundle::class => ['all' => true],
    ```

2.  `assets/controllers.json`:
    ```json
    {
        "controllers": {
            "@symfony/ux-cropperjs": {
                "cropper": {
                    "enabled": true,
                    "fetch": "eager",
                    "autoimport": {
                        "cropperjs/dist/cropper.min.css": true,
                        "@symfony/ux-cropperjs/dist/style.min.css": true
                    }
                }
            },
            "@symfony/ux-dropzone": {
                "dropzone": {
                    "enabled": true,
                    "fetch": "eager",
                    "autoimport": {
                        "@symfony/ux-dropzone/dist/style.min.css": true
                    }
                }
            }
        }
    }
    ```

3.  `importmap.php`:
    ```shell
    php bin/console importmap:require cropperjs@1.7.0 cropperjs/dist/cropper.min.css@1.7.0
    ```

---

## Important Notes

*   **Environment Agnostic**: This bundle is designed to work in any standard Symfony environment (`dev`, `test`, etc.). 
*   **Functional Testing**: The test suite uses `WebTestCase`. Ensure your test environment is correctly configured with a database (e.g., in `phpunit.xml` or `.env.test`) to allow these tests to run successfully.
*   **Autoloading**: If you are integrating this bundle into an existing project, ensure the `F0ska\AutoGridTestBundle\Tests\` namespace is registered in your `composer.json` `autoload-dev` section.
