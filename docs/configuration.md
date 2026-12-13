# Configuration

Every option is set below `parameters.typo3DeadCode` in `phpstan.neon`. None is required.

| Option | Type | Default | Effect |
| --- | --- | --- | --- |
| [`configurationDirectory`](#configurationdirectory) | string or `null` | `null`, detected | Directory scanned for configuration files |
| [`markConstructors`](#markconstructors) | bool | `true` | Constructors, `inject*` and `initializeObject` count as used |
| [`markEventApi`](#markeventapi) | bool | `true` | Public members of dispatched events count as used |
| [`markExtbaseModels`](#markextbasemodels) | bool | `true` | Getters and properties of Extbase models, setters of action arguments count as used |
| [`markFluidAccess`](#markfluidaccess) | bool | `false` | Members named in Fluid variable paths count as used |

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

```yaml
parameters:
  typo3DeadCode:
    configurationDirectory: ../../packages/shop/Configuration
```

The route targets and callbacks of `packages/shop` now count as used, wherever PHPStan runs. A relative path is resolved from the directory of the `.neon` file that sets it.

The directory is scanned for PHP, TypoScript, TSconfig, FlexForm (`*.xml`), text and YAML files. `ext_localconf.php`, `ext_tables.php`, `ext_typoscript_setup.typoscript`, `ext_typoscript_constants.typoscript` and `ext_conf_template.txt` next to it are read as well. `vendor`, `node_modules` and `.git` below it are skipped.

Without the option, the directory is detected:

1. An analysed path named `Configuration` is used.
1. For every other analysed directory, such as `packages/`, each `Configuration` directory below it counts whose parent holds an extension: an `ext_emconf.php`, or a `composer.json` of type `typo3-cms-extension`. `vendor`, `node_modules`, `.git`, `Tests` and `Resources` are skipped, and a symlinked extension is followed.
1. If none is found, `Configuration/` in the working directory is used.

## `markConstructors`

```yaml
parameters:
  typo3DeadCode:
    markConstructors: false
```

An unused `OrderExporter::__construct()` is reported again. With `true` (the default), every constructor, public `inject*` method and public `initializeObject` counts as used. Reporting them is often wrong without a container that creates every class.

## `markEventApi`

```yaml
parameters:
  typo3DeadCode:
    markEventApi: false
```

With `true` (the default), the public methods and properties of an event count as used wherever it is passed to `EventDispatcherInterface::dispatch()`, because listeners in other packages read them and write public properties that are not readonly. Dispatched through an interface or base class, the implementations and overrides of its members count too. Set `false` for a site package without listeners in other packages.

This also hides getters nobody reads. Tag an event that no other package listens to with `@internal` in its PHPDoc, and the detector reports its unused members again. The tag works on a single method or property as well:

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

No other package listens to `OrderExportedEvent`, so an unused `getOrderUid()` is reported. Members that only a subclass declares and objects returned by the getters are not covered.

## `markExtbaseModels`

```yaml
parameters:
  typo3DeadCode:
    markExtbaseModels: false
```

With `true` (the default), the members of a class implementing `TYPO3\CMS\Extbase\DomainObject\DomainObjectInterface` that Extbase reaches without a PHP call count as used: public methods named `get*`, `is*` and `has*`, and every non-static property as read and written. The DataMapper writes the properties directly and the persistence reads them.

Setters, `add*` and `remove*` are not marked for the model itself, because the DataMapper never calls them. Only the property mapper does, for the classes an Extbase action takes as arguments. So a setter is marked on those classes only, which covers plain DTOs: `set*` methods of the parameter types of every `*Action` method of an `ActionController`.

```php
public function saveAction(OrderDemand $demand): void {} // OrderDemand::setStatus() counts as used
```

`Order::setStatus()` on a model that no action takes as an argument is reported.

This also hides getters and properties nobody uses, because the name is all that is checked; set `false` to see them. Nested objects and demands built from settings are not covered, and neither are getters a model inherits from a parent class that does not implement the interface.

## `markFluidAccess`

```yaml
parameters:
  typo3DeadCode:
    markFluidAccess: true
```

With `{order.totalPrice}` in `Resources/Private/Templates/Order/Show.html`, `getTotalPrice()` counts as used.

Every `*.html` and `*.txt` under `Resources/Private/` next to the configuration directory is read. A public property `$foo` and public methods `getFoo()`, `isFoo()` and `hasFoo()` count as used when a variable path such as `{record.foo}` names `foo`. Quoted strings such as translation keys do not count, and `vendor`, `node_modules` and `.git` below `Resources/Private/` are skipped, so a frontend build kept there is not read.

The match is by name only, because the template does not say which class `record` is. A generic name such as `value` or `date` therefore also hides that member on unrelated classes, so it is off by default.
