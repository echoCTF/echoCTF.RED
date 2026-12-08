# Vendored kartik-v widgets

TabsX and the parts of its dependencies, copied from the packages that were locked in `backend/composer.lock`. They are kept here so that `composer` no longer needs the unbound `@dev` and `dev-master` constraints.

Each package keeps its BSD-3-Clause license text in this directory (`LICENSE-*.md`).

| Directory | Upstream | Locked commit |
| --- | --- | --- |
| `.` (TabsX, TabsXAsset, StickyTabsAsset, `assets/`) | kartik-v/yii2-tabs-x | 20e2a2b41c |
| `base/` (only the classes TabsX uses) | kartik-v/yii2-krajee-base | 5c095126d1 |
| `bs5dropdown/` | kartik-v/yii2-bootstrap5-dropdown | 459e4c06c6 |
| `bootstrap-tabs-x/` (css, js, img) | kartik-v/bootstrap-tabs-x | 12e5eeceda |

Changes from upstream:

1. The namespaces are `app\components\tabsx`, `app\components\tabsx\base` and `app\components\tabsx\bs5dropdown`.
2. `TabsXAsset` reads its files from `bootstrap-tabs-x/` instead of `@vendor/kartik-v/bootstrap-tabs-x`.
3. `BootstrapTrait::getDropdownClass()` and `ButtonDropdown::$dropdownClass` point to the vendored dropdown namespace. The resolution logic is unchanged.
