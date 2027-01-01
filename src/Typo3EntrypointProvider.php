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

use PHPStan\Reflection\ReflectionProvider;
use ReflectionMethod;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Provider\{ReflectionBasedMemberUsageProvider, VirtualUsageData};

use function in_array;
use function is_string;

/**
 * Marks methods as used that TYPO3 calls from configuration instead of PHP code.
 */
final class Typo3EntrypointProvider extends ReflectionBasedMemberUsageProvider
{
    private const string EVENT_LISTENER = 'TYPO3\CMS\Core\Attribute\AsEventListener';

    private const string ALLOWED_CALLABLE = 'TYPO3\CMS\Core\Attribute\AsAllowedCallable';

    private const string WEBHOOK_MESSAGE = 'TYPO3\CMS\Core\Attribute\WebhookMessage';

    private const string ACTION_CONTROLLER = 'TYPO3\CMS\Extbase\Mvc\Controller\ActionController';

    private const string DOMAIN_OBJECT_INTERFACE = 'TYPO3\CMS\Extbase\DomainObject\DomainObjectInterface';

    private const string VIEW_HELPER_INTERFACE = 'TYPO3Fluid\Fluid\Core\ViewHelper\ViewHelperInterface';

    /** @var array<string, true>|null "declaringclass::method", lowercase */
    private ?array $entrypoints = null;

    /** @var array<string, true>|null property names read in Fluid templates */
    private ?array $fluidNames = null;

    /** @var array<string, true>|null the same names lowercase, for getter lookups */
    private ?array $fluidGetterNames = null;

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ConfigurationFiles $configurationFiles,
        private readonly bool $markConstructors,
        private readonly bool $markFluidAccess,
        private readonly bool $markExtbaseModels,
    ) {}

    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        // method_exists() ignores the case, so the three convention methods are matched in lowercase.
        $name = strtolower($method->getName());

        if ($this->markConstructors && '__construct' === $method->getName()) {
            return VirtualUsageData::withNote('Instantiated by the TYPO3 dependency injection container');
        }

        // Same rule as TYPO3's AutowireInjectMethodsPass, which adds these calls to every autowired service.
        if ($this->markConstructors && $method->isPublic() && (str_starts_with($method->getName(), 'inject') || 'initializeObject' === $method->getName())) {
            return VirtualUsageData::withNote('Called by the TYPO3 dependency injection container');
        }

        // Extbase resolves the action method from the request, so neither the call nor the action name is in PHP code.
        // initializeView() is declared by no interface, the ActionController finds it with method_exists().
        if ((str_ends_with($method->getName(), 'Action') || 'initializeview' === $name)
            && $this->extends($method->getDeclaringClass()->getName(), self::ACTION_CONTROLLER)
        ) {
            return VirtualUsageData::withNote('Extbase action or initializeView(), called by the ActionController');
        }

        // Fluid 4 falls back to renderStatic() with method_exists(), no interface declares it.
        if ('renderstatic' === $name && $this->extends($method->getDeclaringClass()->getName(), self::VIEW_HELPER_INTERFACE)) {
            return VirtualUsageData::withNote('Called by the Fluid ViewHelper');
        }

        // ContentObjectRenderer::callUserFunction() hands itself over with method_exists(), on any userFunc class.
        if ($method->isPublic() && 'setcontentobjectrenderer' === $name) {
            return VirtualUsageData::withNote('Called by ContentObjectRenderer::callUserFunction()');
        }

        if (isset($this->entrypoints()[self::key($method->getDeclaringClass()->getName(), $method->getName())])) {
            return VirtualUsageData::withNote('Called from TYPO3 configuration (route target, TCA callback, TypoScript userFunc, DataHandler hook, or a Services.yaml tag or factory)');
        }

        // Fluid and the persistence call these getters, no PHP code does. Setters, add* and remove* are left out: the
        // DataMapper assigns properties directly, only the property mapper calls setters, see ActionArgumentProvider.
        if ($this->markExtbaseModels && $method->isPublic() && !$method->isStatic() && 1 === preg_match('/^(?:get|is|has)[A-Z]/', $method->getName())
            && $this->extends($method->getDeclaringClass()->getName(), self::DOMAIN_OBJECT_INTERFACE)
        ) {
            return VirtualUsageData::withNote('Getter of an Extbase domain object, called by Extbase or Fluid');
        }

        if ($this->isAttributeTarget($method)) {
            return VirtualUsageData::withNote('Called by TYPO3 through a PHP attribute');
        }

        // Fluid resolves {record.title} through getTitle(), isTitle() or hasTitle(), matching the name case-insensitively.
        if ($this->markFluidAccess && $method->isPublic() && 1 === preg_match('/^(?:get|is|has)(.+)$/i', $method->getName(), $match)
            && isset($this->fluidGetterNames()[strtolower($match[1])])
        ) {
            return VirtualUsageData::withNote('Read in a Fluid template');
        }

        return null;
    }

    protected function shouldMarkPropertyAsRead(ReflectionProperty $property): ?VirtualUsageData
    {
        if ($this->isModelProperty($property)) {
            return VirtualUsageData::withNote('Property of an Extbase domain object, read by the persistence');
        }

        if ($this->markFluidAccess && $property->isPublic() && !$property->isStatic() && isset($this->fluidNames()[$property->getName()])) {
            return VirtualUsageData::withNote('Read in a Fluid template');
        }

        return null;
    }

    protected function shouldMarkPropertyAsWritten(ReflectionProperty $property): ?VirtualUsageData
    {
        return $this->isModelProperty($property)
            ? VirtualUsageData::withNote('Property of an Extbase domain object, written by the DataMapper')
            : null;
    }

    private function isModelProperty(ReflectionProperty $property): bool
    {
        return $this->markExtbaseModels && !$property->isStatic() && $this->extends($property->getDeclaringClass()->getName(), self::DOMAIN_OBJECT_INTERFACE);
    }

    // Attributes are read by name and arguments only, so this works while the attribute class is not loadable.
    private function isAttributeTarget(ReflectionMethod $method): bool
    {
        if ([] !== $method->getAttributes(self::EVENT_LISTENER) || [] !== $method->getAttributes(self::ALLOWED_CALLABLE)) {
            return true;
        }

        $class = $method->getDeclaringClass();
        // A webhook message names its factory with `method`, `createFromEvent` is the default.
        foreach ([self::EVENT_LISTENER => null, self::WEBHOOK_MESSAGE => 'createFromEvent'] as $attribute => $default) {
            foreach ($class->getAttributes($attribute) as $instance) {
                $name = $instance->getArguments()['method'] ?? $default;
                if (is_string($name) && 0 === strcasecmp($name, $method->getName())) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<string, true>
     */
    private function fluidNames(): array
    {
        if (null !== $this->fluidNames) {
            return $this->fluidNames;
        }

        $reader = new FluidTemplateReader();
        $names = [];
        foreach ($this->configurationFiles->templateFiles() as $file) {
            foreach ($reader->read($file) as $name) {
                $names[$name] = true;
            }
        }

        return $this->fluidNames = $names;
    }

    /**
     * @return array<string, true>
     */
    private function fluidGetterNames(): array
    {
        return $this->fluidGetterNames ??= array_change_key_case($this->fluidNames());
    }

    /**
     * @return array<string, true>
     */
    private function entrypoints(): array
    {
        if (null !== $this->entrypoints) {
            return $this->entrypoints;
        }

        $php = new PhpConfigurationReader();
        $text = new TextFileReader();
        $services = new ServicesYamlReader();

        $entrypoints = [];
        foreach ($this->configurationFiles->configurationFiles() as $file) {
            $targets = match (true) {
                str_ends_with($file, '.yaml') => $services->read($file),
                in_array(pathinfo($file, \PATHINFO_EXTENSION), ['typoscript', 'tsconfig', 'xml', 'txt'], true) => $text->read($file),
                default => $php->read($file),
            };
            foreach ($targets as [$class, $method]) {
                $entrypoints[self::key($this->declaringClass($class, $method), $method)] = true;
            }
        }

        return $this->entrypoints = $entrypoints;
    }

    // PHP resolves class and method names case-insensitively, so configuration may spell them differently.
    private static function key(string $class, string $method): string
    {
        return strtolower($class.'::'.$method);
    }

    // Static reflection, because runtime autoloading fails when Extbase is only known through scanDirectories.
    private function extends(string $class, string $ancestor): bool
    {
        return $this->reflectionProvider->hasClass($ancestor)
            && $this->reflectionProvider->hasClass($class)
            && $this->reflectionProvider->getClass($class)->isSubclassOfClass($this->reflectionProvider->getClass($ancestor));
    }

    // A route may name a child class while the method lives in its parent or a trait.
    private function declaringClass(string $class, string $method): string
    {
        if (!$this->reflectionProvider->hasClass($class)) {
            return $class;
        }

        $reflection = $this->reflectionProvider->getClass($class);

        return $reflection->hasNativeMethod($method)
            ? $reflection->getNativeMethod($method)->getDeclaringClass()->getName()
            : $class;
    }
}
