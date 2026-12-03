<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Container;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface as PsrContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use stdClass;
use ZiraPHP\Core\Container\Container;
use ZiraPHP\Core\Container\Exception\ContainerException;
use ZiraPHP\Core\Container\Exception\NotFoundException;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Tests\Fixtures\AbstractService;
use ZiraPHP\Tests\Fixtures\CircularA;
use ZiraPHP\Tests\Fixtures\FriendlyGreeter;
use ZiraPHP\Tests\Fixtures\GreeterInterface;
use ZiraPHP\Tests\Fixtures\InjectedConsumer;
use ZiraPHP\Tests\Fixtures\InvokableGreeting;
use ZiraPHP\Tests\Fixtures\Mailer;
use ZiraPHP\Tests\Fixtures\NeedsScalar;
use ZiraPHP\Tests\Fixtures\OptionalDependency;
use ZiraPHP\Tests\Fixtures\SelfReferencing;
use ZiraPHP\Tests\Fixtures\SharedClock;
use ZiraPHP\Tests\Fixtures\UserController;
use ZiraPHP\Tests\Fixtures\Variadic;

#[CoversClass(Container::class)]
#[CoversClass(ContainerException::class)]
#[CoversClass(NotFoundException::class)]
final class ContainerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container();
        $this->container->bind(GreeterInterface::class, FriendlyGreeter::class);
    }

    public function testRegistersItselfUnderItsInterfaces(): void
    {
        self::assertSame($this->container, $this->container->get(Container::class));
        self::assertSame($this->container, $this->container->get(ContainerInterface::class));
        self::assertSame($this->container, $this->container->get(PsrContainerInterface::class));
    }

    public function testAutowiresConstructorDependenciesAndDefaults(): void
    {
        $mailer = $this->container->get(Mailer::class);

        self::assertInstanceOf(Mailer::class, $mailer);
        self::assertInstanceOf(FriendlyGreeter::class, $mailer->greeter);
        self::assertSame('noreply@example.test', $mailer->from);
    }

    public function testBindBuildsANewValueEachTime(): void
    {
        self::assertNotSame(
            $this->container->get(GreeterInterface::class),
            $this->container->get(GreeterInterface::class),
        );
    }

    public function testSingletonSharesOneValue(): void
    {
        $this->container->singleton(GreeterInterface::class, FriendlyGreeter::class);

        self::assertSame(
            $this->container->get(GreeterInterface::class),
            $this->container->get(GreeterInterface::class),
        );
    }

    public function testSingletonWithoutConcreteAutowiresTheIdItself(): void
    {
        $this->container->singleton(FriendlyGreeter::class);

        self::assertSame($this->container->get(FriendlyGreeter::class), $this->container->get(FriendlyGreeter::class));
    }

    public function testBindingAMissingClassToItselfFailsOnGet(): void
    {
        $this->container->bind('Missing\\Thing');

        $this->expectException(NotFoundException::class);
        $this->container->get('Missing\\Thing');
    }

    public function testFactoryClosureReceivesTheContainer(): void
    {
        $this->container->bind('mailer.custom', static fn (ContainerInterface $c): Mailer => new Mailer(
            $c->make(FriendlyGreeter::class),
            'team@example.test',
        ));

        $mailer = $this->container->get('mailer.custom');

        self::assertInstanceOf(Mailer::class, $mailer);
        self::assertSame('team@example.test', $mailer->from);
    }

    public function testSetStoresAValueAndOverridesBindings(): void
    {
        $value = new stdClass();
        $this->container->set(GreeterInterface::class, $value);

        self::assertSame($value, $this->container->get(GreeterInterface::class));

        $this->container->bind(GreeterInterface::class, FriendlyGreeter::class);
        self::assertInstanceOf(FriendlyGreeter::class, $this->container->get(GreeterInterface::class));
    }

    public function testSetAcceptsScalarsAndNull(): void
    {
        $this->container->set('config.debug', null);

        self::assertTrue($this->container->has('config.debug'));
        self::assertNull($this->container->get('config.debug'));
    }

    public function testHasAndBound(): void
    {
        self::assertTrue($this->container->has(GreeterInterface::class));
        self::assertTrue($this->container->bound(GreeterInterface::class));
        self::assertTrue($this->container->has(Mailer::class));
        self::assertFalse($this->container->bound(Mailer::class));
        self::assertFalse($this->container->has(AbstractService::class));
        self::assertFalse($this->container->has('Nope\\Missing'));
        self::assertFalse($this->container->has(PsrContainerInterface::class . 'X'));
    }

    public function testUnknownIdThrowsPsrNotFound(): void
    {
        $this->expectException(NotFoundExceptionInterface::class);
        $this->expectExceptionMessage('"unknown.service"');

        $this->container->get('unknown.service');
    }

    public function testUnboundInterfaceDependencyIsReported(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('$greeter of ' . Mailer::class . '::__construct():');

        $container->get(Mailer::class);
    }

    public function testScalarWithoutDefaultIsReported(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('string $dsn');

        $this->container->get(NeedsScalar::class);
    }

    public function testAbstractClassIsNotInstantiable(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('cannot be instantiated');

        $this->container->get(AbstractService::class);
    }

    public function testSingletonAttributeSharesAutowiredInstances(): void
    {
        self::assertSame($this->container->get(SharedClock::class), $this->container->get(SharedClock::class));
    }

    public function testInjectAttributeUsesTheNamedEntry(): void
    {
        $this->container->set('config.app_name', 'ZiraPHP');

        $consumer = $this->container->get(InjectedConsumer::class);

        self::assertInstanceOf(InjectedConsumer::class, $consumer);
        self::assertSame('ZiraPHP', $consumer->appName);
    }

    public function testNullableDependencyFallsBackToNull(): void
    {
        $consumer = (new Container())->get(OptionalDependency::class);

        self::assertInstanceOf(OptionalDependency::class, $consumer);
        self::assertNull($consumer->greeter);
    }

    public function testOptionalDependencyKeepsItsDefaultUnlessRegistered(): void
    {
        self::assertNull($this->container->make(SelfReferencing::class)->parent);

        $parent = new SelfReferencing();
        $this->container->set(SelfReferencing::class, $parent);
        self::assertSame($parent, $this->container->make(SelfReferencing::class)->parent);
    }

    public function testVariadicParametersAreLeftEmpty(): void
    {
        self::assertSame([], $this->container->make(Variadic::class)->items);
    }

    public function testCircularDependencyIsDetected(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(CircularA::class . ' -> ');

        $this->container->get(CircularA::class);
    }

    public function testCircularAliasIsDetected(): void
    {
        $this->container->bind('a', 'b');
        $this->container->bind('b', 'a');

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('Circular dependency: a -> b -> a.');

        $this->container->get('a');
    }

    public function testResolvingStackRecoversAfterFailure(): void
    {
        try {
            $this->container->get(NeedsScalar::class);
            self::fail('Expected an exception.');
        } catch (ContainerException) {
        }

        self::assertSame('postgres://db', $this->container->make(NeedsScalar::class, ['dsn' => 'postgres://db'])->dsn);
    }

    public function testMakeBuildsFreshInstancesWithParameters(): void
    {
        $shared = $this->container->get(SharedClock::class);

        self::assertNotSame($shared, $this->container->make(SharedClock::class));

        $greeter = new FriendlyGreeter();
        $mailer = $this->container->make(
            Mailer::class,
            [GreeterInterface::class => $greeter, 'from' => 'me@example.test'],
        );
        self::assertSame($greeter, $mailer->greeter);
        self::assertSame('me@example.test', $mailer->from);
    }

    public function testMakeMatchesObjectParametersByInstanceType(): void
    {
        $greeter = new FriendlyGreeter();

        self::assertSame($greeter, $this->container->make(Mailer::class, ['anything' => $greeter])->greeter);
    }

    public function testMakeUnknownClassThrowsNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        /** @phpstan-ignore argument.type (deliberately invalid class name) */
        $this->container->make('Nope\\Missing');
    }

    public function testCallClosureWithNamedAndContainerArguments(): void
    {
        $result = $this->container->call(
            static fn (GreeterInterface $greeter, string $name): string => $greeter->greet($name),
            ['name' => 'Ada'],
        );

        self::assertSame('Hello, Ada!', $result);
    }

    public function testCallCoercesNumericStringsLikePhpDoes(): void
    {
        self::assertSame(42, $this->container->call(static fn (int $id): int => $id, ['id' => '42']));
    }

    public function testCallControllerArrayResolvesTheInstance(): void
    {
        $request = new \Nyholm\Psr7\ServerRequest('GET', '/users/7');

        $result = $this->container->call(
            [UserController::class, 'show'],
            ['id' => '7', \Psr\Http\Message\ServerRequestInterface::class => $request],
        );

        self::assertSame(['id' => 7, 'greeting' => 'Hello, user!', 'path' => '/users/7'], $result);
    }

    public function testCallDoubleColonStrings(): void
    {
        self::assertSame('v1', $this->container->call(UserController::class . '::version'));
        self::assertSame(
            'Hello, user!',
            $this->container->call(FriendlyGreeter::class . '::greet', ['name' => 'user']),
        );
    }

    public function testCallInvokableClassName(): void
    {
        self::assertSame('Hello, Bob!', $this->container->call(InvokableGreeting::class, ['name' => 'Bob']));
    }

    public function testCallFunctionName(): void
    {
        self::assertSame('ABC', $this->container->call('strtoupper', ['string' => 'abc']));
    }

    public function testCallRejectsNonCallables(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('Cannot call a value of type array.');

        $this->container->call([FriendlyGreeter::class, 'missingMethod']);
    }

    public function testCallRejectsUnknownStrings(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('Cannot call a value of type string.');

        $this->container->call('not_a_function_or_class');
    }

    public function testUnresolvableClosureParameterIsReported(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessageMatches('/string \$value of the closure at .*ContainerTest\.php:\d+:/');

        $this->container->call(static fn (string $value): string => $value);
    }
}
