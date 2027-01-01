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
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ReflectionProvider;
use ReflectionMethod;
use ShipMonk\PHPStan\DeadCode\Graph\{ClassMethodRef, ClassMethodUsage, UsageOrigin};
use ShipMonk\PHPStan\DeadCode\Provider\{MemberUsageProvider, VirtualUsageData};

/**
 * Marks the setters of the classes an Extbase action takes as arguments, because the property mapper calls them.
 *
 * The argument may be an interface or base class, so the implementations and overrides of its setters count too.
 */
final readonly class ActionArgumentProvider implements MemberUsageProvider
{
    private const string ACTION_CONTROLLER = 'TYPO3\CMS\Extbase\Mvc\Controller\ActionController';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private bool $enabled,
    ) {}

    public function getUsages(Node $node, Scope $scope): array
    {
        // The detector's own providers check InClassNode the same way, PHPStan offers no other hook for a method.
        if (!$this->enabled || !$node instanceof InClassMethodNode || !$this->isAction($node, $scope)) { // @phpstan-ignore phpstanApi.instanceofAssumption
            return [];
        }

        $classNames = [];
        foreach ($node->getMethodReflection()->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                $classNames = [...$classNames, ...$parameter->getType()->getObjectClassNames()];
            }
        }

        $origin = UsageOrigin::createVirtual($this, VirtualUsageData::withNote('Setter called by the Extbase property mapper'));

        return array_merge(...array_map(
            fn (string $className): array => $this->setterUsages($className, $origin),
            array_unique($classNames),
        ));
    }

    private function isAction(InClassMethodNode $node, Scope $scope): bool
    {
        return $node->getMethodReflection()->isPublic()
            && str_ends_with($node->getMethodReflection()->getName(), 'Action')
            && $this->reflectionProvider->hasClass(self::ACTION_CONTROLLER)
            && $scope->isInClass()
            && $scope->getClassReflection()->isSubclassOfClass($this->reflectionProvider->getClass(self::ACTION_CONTROLLER));
    }

    /**
     * @return list<ClassMethodUsage>
     */
    private function setterUsages(string $className, UsageOrigin $origin): array
    {
        if (!$this->reflectionProvider->hasClass($className)) {
            return [];
        }

        $usages = [];
        foreach ($this->reflectionProvider->getClass($className)->getNativeReflection()->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (!$method->isStatic() && 1 === preg_match('/^set[A-Z]/', $method->getName())) {
                $usages[] = new ClassMethodUsage($origin, new ClassMethodRef($method->getDeclaringClass()->getName(), $method->getName(), possibleDescendant: true));
            }
        }

        return $usages;
    }
}
