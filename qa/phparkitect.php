<?php

declare(strict_types=1);

use Arkitect\ClassSet;
use Arkitect\CLI\Config;
use Arkitect\Expression\ForClasses\NotDependsOnTheseNamespaces;
use Arkitect\Expression\ForClasses\ResideInOneOfTheseNamespaces;
use Arkitect\Rules\Rule;

// The reference's layer rules (kruu-monolith-concept qa/phparkitect.php) minus those about messaging, which this
// project does not have. Redis, the XAUS HTTP client and the lock store are mechanisms like Symfony and Doctrine.
return static function (Config $config): void {
    $src = ClassSet::fromDir(__DIR__ . '/../src');
    $mechanisms = ['Symfony', 'Doctrine', 'CuyZ', 'Predis', 'GuzzleHttp', 'Kevinrob', 'League'];
    $rules = [];

    $rules[] = Rule::allClasses()
        ->that(new ResideInOneOfTheseNamespaces('App\Modules\*\Domain'))
        ->should(new NotDependsOnTheseNamespaces([...$mechanisms, 'Psr']))
        ->because('the domain is plain PHP and is tested without the framework');

    $rules[] = Rule::allClasses()
        ->that(new ResideInOneOfTheseNamespaces('App\Shared\Domain'))
        ->should(new NotDependsOnTheseNamespaces([...$mechanisms, 'Psr']))
        ->because('module domains build on it, so it is plain PHP too');

    $rules[] = Rule::allClasses()
        ->that(new ResideInOneOfTheseNamespaces('App\Modules\*\Application'))
        ->should(new NotDependsOnTheseNamespaces($mechanisms))
        ->because('Application depends on abstractions, not on mechanisms');

    $rules[] = Rule::allClasses()
        // phpcs:ignore Kruu.Functions.RequireNamedArguments -- variadic string ...$namespaces cannot be named
        ->that(new ResideInOneOfTheseNamespaces('App\Modules\*\Domain', 'App\Modules\*\Application'))
        ->should(new NotDependsOnTheseNamespaces(['App\Modules\*\Infrastructure', 'App\Modules\*\Presentation']))
        ->because('inner layers know nothing about outer ones');

    $rules[] = Rule::allClasses()
        ->that(new ResideInOneOfTheseNamespaces('App\Modules\*\Contracts'))
        ->should(new NotDependsOnTheseNamespaces([...$mechanisms, 'App\Modules\*\Domain', 'App\Modules\*\Application']))
        ->because('a contract is plain data and interfaces another module can depend on');

    $config->add($src, ...$rules);
};
