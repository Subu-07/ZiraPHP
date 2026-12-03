<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Container;

use ZiraPHP\Interfaces\ApplicationInterface;

/**
 * Packages register their services through a provider.
 *
 * register() only binds services. boot() runs once every provider is
 * registered, so it may use services from other providers.
 */
interface ServiceProviderInterface
{
    public function register(ContainerInterface $container): void;

    public function boot(ApplicationInterface $application): void;
}
