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

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\{Node, NodeFinder};
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use ShipMonk\PHPStan\DeadCode\Graph\{ClassMethodRef, ClassMethodUsage, UsageOrigin};
use ShipMonk\PHPStan\DeadCode\Provider\{MemberUsageProvider, VirtualUsageData};

/**
 * Reads registrations from the analysed PHP code, such as a hook registered in a class that `ext_localconf.php` calls.
 *
 * The usage has a virtual origin: the code that registers may run from a file that is not analysed.
 */
final readonly class AnalysedRegistrationProvider implements MemberUsageProvider
{
    private TargetCollector $collector;

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
        $this->collector = new TargetCollector();
    }

    public function getUsages(Node $node, Scope $scope): array
    {
        $targets = $this->collector->targetsOf($node);
        if ($node instanceof Assign && $this->collector->isScOptions($node->var)) {
            foreach ($this->classNamesIn($node->expr, $scope) as $class) {
                foreach (TargetCollector::HOOK_METHODS as $method) {
                    $targets[] = [$class, $method];
                }
            }
        }

        $origin = UsageOrigin::createVirtual($this, VirtualUsageData::withNote('Registered in PHP code for TYPO3 to call'));
        $usages = [];
        foreach ($targets as [$class, $method]) {
            $declaringClass = $this->declaringClass($class, $method);
            if (null !== $declaringClass) {
                $usages[] = new ClassMethodUsage($origin, new ClassMethodRef($declaringClass, $method, possibleDescendant: false));
            }
        }

        return $usages;
    }

    /**
     * A hook list held in a variable has no constant type once it is merged with `$GLOBALS`, but its parts do.
     *
     * @return list<string>
     */
    private function classNamesIn(Expr $expression, Scope $scope): array
    {
        $names = [];
        foreach ((new NodeFinder())->findInstanceOf([$expression], Expr::class) as $part) {
            $type = $scope->getType($part);
            foreach ($type->getConstantStrings() as $string) {
                $names[$string->getValue()] = true;
            }
            foreach ($type->getConstantArrays() as $array) {
                foreach ([...$array->getKeyTypes(), ...$array->getValueTypes()] as $item) {
                    foreach ($item->getConstantStrings() as $string) {
                        $names[$string->getValue()] = true;
                    }
                }
            }
        }

        return array_values(array_filter(array_map(strval(...), array_keys($names)), $this->reflectionProvider->hasClass(...)));
    }

    // A registration may name a child class while the method lives in its parent or a trait.
    private function declaringClass(string $class, string $method): ?string
    {
        if (!$this->reflectionProvider->hasClass($class)) {
            return null;
        }

        $reflection = $this->reflectionProvider->getClass($class);

        return $reflection->hasNativeMethod($method)
            ? $reflection->getNativeMethod($method)->getDeclaringClass()->getName()
            : null;
    }
}
