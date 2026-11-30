# Entry points

| Source | Marked as used |
|--------|----------------|
| `Configuration/**/*.php` | Route targets `Foo::class . '::bar'` and `'Vendor\Foo::bar'`, and TCA callbacks such as `'itemsProcFunc' => Foo::class . '->bar'` or `'userFunc' => 'Vendor\Foo->bar'` |
| `Configuration/**/*.typoscript`, `*.tsconfig`, `*.xml`, `*.txt` | Every `Vendor\Foo->bar` and `Vendor\Foo::bar` in the text, wherever it stands: `userFunc`, `postUserFunc`, a FlexForm `<itemsProcFunc>` or `<displayCond>USER:…`, TSconfig. Comments are excluded and XML entities such as `-&gt;` are decoded |
| `Configuration/**/*.yaml` | In the `services` section: the `method` of a tag, such as an `event.listener` with `method: onEvent`, and a `factory` written as `['@Vendor\Foo', 'create']` or `['Vendor\Foo', 'create']`. A factory service registered under a name such as `@my.factory` is resolved through its `class` |
| `ext_localconf.php`, `ext_tables.php`, `ext_typoscript_setup.typoscript`, `ext_typoscript_constants.typoscript`, `ext_conf_template.txt` | The same targets as in `Configuration/**/*.php` or the text files above, such as `'clearCachePostProc'][] = Foo::class . '->bar'`, and classes registered below `SC_OPTIONS`, as value or as array key such as `['tce']['formevals'][Foo::class]`. Their hook methods count as used: the DataHandler ones such as `processDatamap_afterDatabaseOperations`, the form evaluations `evaluateFieldValue`, `deevaluateFieldValue` and `returnFieldJS`, and the EXT:form hooks. The list of names is fixed, not tied to the hook array |
| Any class | `__construct`, because the container instantiates it |
| Any class | Public `inject*` methods and a public `initializeObject`, which the container calls on autowired services. Both rows follow [`markConstructors`](configuration.md#markconstructors) |
| Extbase controllers | Every `*Action` method, `initialize*Action` included, and `initializeView` of a class extending `ActionController` |
| ViewHelpers | `renderStatic` of a class implementing `ViewHelperInterface`, which Fluid 4 calls as a fallback and Fluid 5 no longer does |
| Any class | A public `setContentObjectRenderer`, which `ContentObjectRenderer::callUserFunction()` calls on a userFunc class. The name alone decides, so it also keeps the method on a class that is no userFunc target |
| Extbase domain objects | Public `get*`, `is*` and `has*` methods and non-static properties of a class implementing `DomainObjectInterface`, with [`markExtbaseModels`](configuration.md#markextbasemodels) |
| Extbase action arguments | Public `set*` methods of the parameter types of every `*Action` method, with [`markExtbaseModels`](configuration.md#markextbasemodels) |
| TYPO3 attributes | A method with `#[AsEventListener]` or `#[AsAllowedCallable]`, the method named by `method` in a class-level `#[AsEventListener]`, and the factory of a `#[WebhookMessage]` class: `createFromEvent`, or the name given by `method`. Only the named `method` argument is read, and a method inherited from a parent class is not covered |
| Dispatched events | Public methods and properties, unless [`markEventApi`](configuration.md#markeventapi) is off or the event or member is tagged `@internal` |
| Fluid templates | Getters and public properties named in variable paths, with [`markFluidAccess`](configuration.md#markfluidaccess) |

```php
// Configuration/Backend/AjaxRoutes.php
'target' => FacetsModalController::class . '::configuration', // FacetsModalController::configuration counts as used
```

The same targets are also read from the analysed PHP code, such as a hook registered in a class that `ext_localconf.php` calls, or a hook list held in a variable and merged with `$GLOBALS`. These count even when the registering code is never called from an analysed place, because it may run from a file that is not analysed.

Class names are resolved to fully qualified names, so two classes with the same short name do not cover each other. A route that names a child class also covers a method declared in its parent class or in a trait. A PHP file that cannot be parsed is skipped.

## Not covered

- Fluid templates, unless `markFluidAccess` is on, `calls` and `configurator` in `Services.yaml`, `Services.php` and hook methods that are not in the fixed list of names. Methods that are only reachable from there are still reported.
- Properties of value objects that Fluid templates or JSON serialisation read. Set `shipmonkDeadCode.detect.deadProperties.neverRead` to `false` if that produces noise.
- Overrides of TYPO3 base classes and interfaces, such as ViewHelpers, toolbar items and event listeners. The detector's own vendor provider already handles them.
- Public API for other packages. Mark it with `@api` in the PHPDoc, the detector honours that out of the box:

```php
/**
 * @api
 */
public function configByContext(): void {}
```
