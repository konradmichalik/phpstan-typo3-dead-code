<?php

declare(strict_types=1);

/*
 * This file is part of the "phpstan-typo3-dead-code" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\PhpStanTypo3DeadCode;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use ReflectionMethod;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Enum\AccessType;
use ShipMonk\PHPStan\DeadCode\Graph\{ClassMethodRef, ClassMethodUsage, ClassPropertyRef, ClassPropertyUsage, UsageOrigin};
use ShipMonk\PHPStan\DeadCode\Provider\MemberUsageProvider;

/**
 * Marks the public members of a PSR-14 event as used where it is dispatched, because listeners in other packages read them.
 * An event or member tagged `@internal` is left to the detector.
 */
final readonly class EventApiProvider implements MemberUsageProvider
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private bool $enabled,
    ) {}

    public function getUsages(Node $node, Scope $scope): array
    {
        if (!$this->enabled || !$this->isDispatch($node, $scope)) {
            return [];
        }

        $origin = UsageOrigin::createRegular($node, $scope);
        $usages = [];
        foreach ($scope->getType($node->getArgs()[0]->value)->getObjectClassNames() as $className) {
            if (!$this->reflectionProvider->hasClass($className)) {
                continue;
            }

            $eventReflection = $this->reflectionProvider->getClass($className);
            if ($eventReflection->isInternal()) {
                continue;
            }

            // The dispatched type may be an interface or base class, so implementations and overrides count too.
            $event = $eventReflection->getNativeReflection();
            foreach ($event->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($eventReflection->getMethod($method->getName(), $scope)->isInternal()->yes()) {
                    continue;
                }

                $usages[] = new ClassMethodUsage(
                    $origin,
                    new ClassMethodRef($method->getDeclaringClass()->getName(), $method->getName(), possibleDescendant: true),
                );
            }
            foreach ($event->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
                if ($eventReflection->getProperty($property->getName(), $scope)->isInternal()->yes()) {
                    continue;
                }

                $reference = new ClassPropertyRef($property->getDeclaringClass()->getName(), $property->getName(), possibleDescendant: true);
                $usages[] = new ClassPropertyUsage($origin, $reference, AccessType::READ);
                // Mutable events hand data back: listeners write the property and the emitter reads it.
                if (!$property->isReadOnly()) {
                    $usages[] = new ClassPropertyUsage($origin, $reference, AccessType::WRITE);
                }
            }
        }

        return $usages;
    }

    /**
     * @phpstan-assert-if-true MethodCall $node
     */
    private function isDispatch(Node $node, Scope $scope): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && 'dispatch' === $node->name->toLowerString()
            && !$node->isFirstClassCallable()
            && [] !== $node->getArgs()
            && (new ObjectType('Psr\EventDispatcher\EventDispatcherInterface'))->isSuperTypeOf($scope->getType($node->var))->yes();
    }
}
