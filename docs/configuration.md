# Configuration options

```yaml
parameters:
  typo3DeadCode:
    configurationDirectory: ../../Configuration
    markConstructors: true
    markEventApi: true
    markExtbaseModels: true
    markFluidAccess: false
```

## `configurationDirectory`

Default: none

Directory scanned for PHP, TypoScript, TSconfig, FlexForm (`*.xml`), text and YAML files. `ext_localconf.php`, `ext_tables.php`, `ext_typoscript_setup.typoscript`, `ext_typoscript_constants.typoscript` and `ext_conf_template.txt` next to it are read as well. `vendor`, `node_modules` and `.git` below it are skipped. A relative path is resolved from the directory of the `.neon` file that sets it.

```yaml
parameters:
  typo3DeadCode:
    configurationDirectory: ../../packages/shop/Configuration
```

The route targets and callbacks of `packages/shop` now count as used, wherever PHPStan runs. Without the option, an analysed path named `Configuration` is used. For every other analysed directory, such as `packages/`, each `Configuration` directory below it counts whose parent holds an extension: an `ext_emconf.php`, or a `composer.json` of type `typo3-cms-extension`. `vendor`, `node_modules`, `.git`, `Tests` and `Resources` are skipped. A symlinked extension is followed. If none is found, `Configuration/` in the working directory is used.

## `markConstructors`

Default: `true`

Treats every constructor, public `inject*` method and public `initializeObject` as used. Set `false` to let the detector report them, which is often wrong without a container that creates every class.

```yaml
parameters:
  typo3DeadCode:
    markConstructors: false
```

An unused `OrderExporter::__construct()` is reported again.

## `markEventApi`

Default: `true`

Treats the public methods and properties of an event as used wherever it is passed to `EventDispatcherInterface::dispatch()`, because listeners in other packages read them and write public properties that are not readonly. Dispatched through an interface or base class, the implementations and overrides of its members count too.

This also hides getters nobody reads. Tag an event that no other package listens to with `@internal` in its PHPDoc, and the detector reports its unused members again. The tag works on a single method or property as well. Set `false` for a site package without listeners in other packages. Members that only a subclass declares and objects returned by the getters are not covered.

```php
/**
 * @internal
 */
final class OrderExportedEvent
{
    public function __construct(private readonly int $orderUid) {}

    public function getOrderUid(): int
    {
        return $this->orderUid;
    }
}
```

No other package listens to `OrderExportedEvent`, so an unused `getOrderUid()` is reported.

## `markExtbaseModels`

Default: `true`

Treats the members of a class implementing `TYPO3\CMS\Extbase\DomainObject\DomainObjectInterface` as used that Extbase reaches without a PHP call: public methods named `get*`, `is*` and `has*`, and every non-static property as read and written. The DataMapper writes the properties directly and the persistence reads them. Setters, `add*` and `remove*` are not marked for the model itself, because the DataMapper never calls them: only the property mapper does, for the classes an Extbase action takes as arguments (see below).

This also hides getters and properties nobody uses, because the name is all that is checked. Set `false` to see them. A setter is only marked on the classes an Extbase action takes as arguments, which covers plain DTOs: `set*` methods of the parameter types of every `*Action` method of an `ActionController`. Nested objects and demands built from settings are not covered, and neither are getters a model inherits from a parent class that does not implement the interface.

```php
public function saveAction(OrderDemand $demand): void {} // OrderDemand::setStatus() counts as used
```

`Order::setStatus()` on a model that no action takes as an argument is reported.

## `markFluidAccess`

Default: `false`

Reads every `*.html` and `*.txt` under `Resources/Private/` next to the configuration directory and treats a public property `$foo` and public methods `getFoo()`, `isFoo()` and `hasFoo()` as used when a variable path such as `{record.foo}` names `foo`. Quoted strings such as translation keys do not count. `vendor`, `node_modules` and `.git` below `Resources/Private/` are skipped, so a frontend build kept there is not read.

The match is by name only, because the template does not say which class `record` is. A generic name such as `value` or `date` therefore also hides that member on unrelated classes, so it is off by default.

```yaml
parameters:
  typo3DeadCode:
    markFluidAccess: true
```

With `{order.totalPrice}` in `Resources/Private/Templates/Order/Show.html`, `getTotalPrice()` counts as used.
