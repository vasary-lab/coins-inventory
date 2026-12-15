<?php

declare(strict_types=1);

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * Replaces KernelTrait::configureContainer(), which Symfony calls via reflection
     * (Symfony\Component\DependencyInjection\Kernel\KernelTrait) — hence "unused" in the IDE.
     * Adds the module DI configs: src/Modules/<Module>/Infrastructure/Symfony.
     *
     * @throws \InvalidArgumentException when src/Modules does not exist
     * @noinspection PhpUnusedPrivateMethodInspection
     */
    private function configureContainer(
        ContainerConfigurator $container,
        LoaderInterface $loader,
        ContainerBuilder $builder,
    ): void {
        $configDir = $this->getConfigDir();

        $container->import($configDir . '/{packages}/*.{php,yaml}');
        $container->import($configDir . '/{packages}/' . $this->environment . '/*.{php,yaml}');
        $container->import($configDir . '/services.yaml');
        $container->import($this->getProjectDir() . '/src/Modules/*/Infrastructure/Symfony/*.{php,yaml}');
        // Last, so config/services_test.yaml can replace a module's service (the XAUS HTTP client).
        $container->import($configDir . '/{services}_' . $this->environment . '.yaml');

        $builder->addResource(new DirectoryResource(
            resource: $this->getProjectDir() . '/src/Modules',
            pattern: '/^services\.(php|yaml)$/',
        ));
    }

    /**
     * Replaces KernelTrait::getAllowedEnvs(); any other APP_ENV fails to boot.
     *
     * @return list<string> An array of allowed values for APP_ENV
     * @noinspection PhpUnusedPrivateMethodInspection
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
