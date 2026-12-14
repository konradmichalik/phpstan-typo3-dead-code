# Background

How the provider finds entry points, how it works with PHPStan's result cache, and what it does not cover.

## How entry points are found

The route targets, callbacks and `SC_OPTIONS` registrations from the [entry point table](reference.md#entry-points) are also read from the analysed PHP code, such as a hook registered in a class that `ext_localconf.php` calls, or a hook list held in a variable and merged into an assignment to a `SC_OPTIONS` entry, such as `$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS'][...] = array_merge($hooks, ...)`. A merge assigned to `$GLOBALS['TYPO3_CONF_VARS']` as a whole is not recognized, and the class names in the list must be constant strings or `::class` constants. These count even when the registering code is never called from an analysed place, because it may run from a file that is not analysed.

Class names are resolved to fully qualified names, so two classes with the same short name do not cover each other. A route that names a child class also covers a method declared in its parent class or in a trait. A PHP file that cannot be parsed is skipped.

## Result cache

The result depends on every file read from the [configuration directory](configuration.md#configurationdirectory), on five files next to it (`ext_localconf.php`, `ext_tables.php`, `ext_typoscript_setup.typoscript`, `ext_typoscript_constants.typoscript` and `ext_conf_template.txt`, but not `ext_emconf.php`) and, with [`markFluidAccess`](configuration.md#markfluidaccess), on the Fluid templates. The extension adds them to the key of PHPStan's result cache, so a change to one of them alone is picked up by the next run. Nothing has to be cleared.

## Known limitations

The provider does not cover:

- Fluid templates, unless `markFluidAccess` is on, `calls` and `configurator` in `Services.yaml`, service definitions in `Services.php` (only `Foo::class . '::bar'` and literal `'Vendor\Foo::bar'` or `'Vendor\Foo->bar'` strings in it are picked up), and hook methods that are not in the fixed list of names. Methods that are only reachable from there are still reported
- Properties of value objects that Fluid templates or JSON serialisation read. Set `shipmonkDeadCode.detect.deadProperties.neverRead` to `false` if that produces noise
- Overrides of TYPO3 base classes and interfaces, such as ViewHelpers, toolbar items and event listeners. The detector's own vendor provider already handles them
- Public API for other packages. Mark it with `@api` in the PHPDoc, the detector honours that out of the box:

```php
/**
 * @api
 */
public function configurationByContext(): void {}
```
