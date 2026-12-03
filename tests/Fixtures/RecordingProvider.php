<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Fixtures;

use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;

final class RecordingProvider implements ServiceProviderInterface
{
    /** @var list<string> */
    public array $calls = [];

    public function register(ContainerInterface $container): void
    {
        $this->calls[] = 'register';
        $container->bind(GreeterInterface::class, FriendlyGreeter::class);
    }

    public function boot(ApplicationInterface $application): void
    {
        $this->calls[] = 'boot';
        $application->getRouter()->get('/provided', static fn (): string => 'from provider');
    }
}
