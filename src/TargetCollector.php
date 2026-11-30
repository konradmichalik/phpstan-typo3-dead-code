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

use PhpParser\Node\{ArrayItem, Identifier, Name};
use PhpParser\Node\Expr\{ArrayDimFetch, Assign, ClassConstFetch};
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Scalar\String_;
use PhpParser\{Node, NodeVisitorAbstract};

/**
 * Collects `Foo::class . '::bar'`, `Foo::class . '->bar'`, `'Vendor\Foo::bar'`, `'Vendor\Foo->bar'`,
 * an invokable `'target' => Foo::class` and DataHandler hook classes registered in `SC_OPTIONS`.
 *
 * Runs after the NameResolver and looks at a node when it is left, so its child names are resolved by then.
 */
final class TargetCollector extends NodeVisitorAbstract
{
    // Methods TYPO3 calls with method_exists() on an object registered below SC_OPTIONS, as of TYPO3 13 and 14.
    // The list is flat on purpose: a class registered for one hook also gets the names of the others, which keeps the rule simple.
    private const HOOK_METHODS = [
        // DataHandler
        'processDatamap_beforeStart',
        'processDatamap_preProcessFieldArray',
        'processDatamap_postProcessFieldArray',
        'processDatamap_afterDatabaseOperations',
        'processDatamap_afterAllOperations',
        'checkRecordUpdateAccess',
        'processCmdmap_beforeStart',
        'processCmdmap_preProcess',
        'processCmdmap',
        'processCmdmap_postProcess',
        'processCmdmap_afterFinish',
        'processCmdmap_deleteAction',
        'processCmdmap_discardAction',
        'processTranslateTo_copyAction',
        'moveRecord',
        'moveRecord_firstElementPostProcess',
        'moveRecord_afterAnotherElementPostProcess',
        'checkModifyAccessList',
        'checkFlexFormValue_beforeMerge',
        // FormEngine and DataHandler form evaluations, registered below tce/formevals with the class as array key
        'evaluateFieldValue',
        'deevaluateFieldValue',
        'returnFieldJS',
        // EXT:form
        'initializeFormElement',
        'beforeRendering',
        'afterSubmit',
        'afterInitializeCurrentPage',
        'beforeRemoveFromParentRenderable',
        'beforeFormSave',
        'beforeFormDuplicate',
        'beforeFormDelete',
        'beforeFormCreate',
        'afterBuildingFinished',
        'addAdditionalPropertyPaths',
    ];

    /** @var list<array{string, string}> */
    public array $targets = [];

    public function leaveNode(Node $node): null
    {
        foreach ($this->targetsOf($node) as $target) {
            $this->targets[] = $target;
        }

        return null;
    }

    /**
     * @return list<array{string, string}>
     */
    public function targetsOf(Node $node): array
    {
        if ($node instanceof Concat && $node->right instanceof String_ && 1 === preg_match('/^(?:::|->)(\w+)$/', $node->right->value, $match)) {
            $class = $this->classConstant($node->left);

            return null === $class ? [] : [[$class, $match[1]]];
        }

        if ($node instanceof String_ && 1 === preg_match('/^\\\\?([\w\\\\]+)(?:::|->)(\w+)$/', $node->value, $match)) {
            return [[$match[1], $match[2]]];
        }

        if ($node instanceof ArrayItem && $node->key instanceof String_ && 'target' === $node->key->value) {
            $class = $this->classConstant($node->value);

            return null === $class ? [] : [[$class, '__invoke']];
        }

        if ($node instanceof Assign && $this->isScOptions($node->var)) {
            $classes = array_unique(array_filter([
                $this->keyClass($node->var),
                $this->classConstant($node->expr) ?? $this->className($node->expr),
            ]));

            return self::hookTargets($classes);
        }

        return [];
    }

    /**
     * @param iterable<string> $classes
     *
     * @return list<array{string, string}> every hook method name for each class
     */
    public static function hookTargets(iterable $classes): array
    {
        $targets = [];
        foreach ($classes as $class) {
            foreach (self::HOOK_METHODS as $method) {
                $targets[] = [$class, $method];
            }
        }

        return $targets;
    }

    public function isScOptions(Node $var): bool
    {
        while ($var instanceof ArrayDimFetch) {
            if ($var->dim instanceof String_ && 'SC_OPTIONS' === $var->dim->value) {
                return true;
            }
            $var = $var->var;
        }

        return false;
    }

    // `...['formevals'][Foo::class] = ''` registers Foo as array key. A string key counts only with a namespace.
    private function keyClass(Node $var): ?string
    {
        $key = $var instanceof ArrayDimFetch ? $var->dim : null;
        if ($key instanceof String_ && !str_contains($key->value, '\\')) {
            return null;
        }

        return null === $key ? null : $this->classConstant($key) ?? $this->className($key);
    }

    private function classConstant(Node $node): ?string
    {
        if ($node instanceof ClassConstFetch
            && $node->class instanceof Name
            && $node->name instanceof Identifier
            && 'class' === $node->name->toLowerString()
        ) {
            return $node->class->toString();
        }

        return null;
    }

    private function className(Node $node): ?string
    {
        return $node instanceof String_ && 1 === preg_match('/^\\\\?([\w\\\\]+)$/', $node->value, $match) ? $match[1] : null;
    }
}
