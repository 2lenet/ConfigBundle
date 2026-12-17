<h1 align="center">ConfigBundle</h1>

<p align="center">
    <a href="https://github.com/2lenet/ConfigBundle/actions" target="_blank">
        <img src="https://github.com/2lenet/ConfigBundle/actions/workflows/phpstan.yml/badge.svg?branch=main" alt="PHPStan status">
    </a>
    <a href="https://github.com/2lenet/ConfigBundle/actions" target="_blank">
        <img src="https://github.com/2lenet/ConfigBundle/actions/workflows/phpunit.yml/badge.svg?branch=main" alt="PHPUnit status">
    </a>
    <a href="https://github.com/2lenet/ConfigBundle/actions" target="_blank">
        <img src="https://github.com/2lenet/ConfigBundle/actions/workflows/validate.yml/badge.svg?branch=main" alt="PHPCS status">
    </a>
</p>

Symfony bundle that gives you an easy configuration for your app: typed values (boolean, text, number, password)
stored in your database, read and written from your code or from Twig, and edited on a configuration screen for
[Crudit](https://github.com/2lenet/CruditBundle).

## Installation

```bash
composer require 2lenet/config-bundle
```

The bundle only ships a trait to use in your own `Config` entity and a repository to extend. See
[Installation](docs/installation.md) for the entity, the repository, the routes and the migration.

## Upgrade

- From 1.6 to 1.7: see [UPGRADE-1.7.md](UPGRADE-1.7.md).

## Translations

The bundle ships with translations for the following locales: `fr`, `en`, `de`, `it`.

To use a different locale, override the keys in your own translation file under the `LleConfigBundle` domain.

## Recipes

- [Installation and setting up](docs/installation.md)
- [Customize the entity and the repository](docs/customization.md)
- [Read and write configurations](docs/usage.md)
- [List of available commands (warm-up)](docs/commands.md)
- [The configuration screen](docs/screen.md)
- [Restrict access by group (roles)](docs/group_roles.md)
- [Multi-tenant](docs/multitenant.md)
- [Cache](docs/cache.md)
