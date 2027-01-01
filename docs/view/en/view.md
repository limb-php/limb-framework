# VIEW package

The VIEW package provides a "view" abstraction and infrastructure for rendering templates of various types.

## View. The lmbView class

The base class for all views is the abstract **lmbView** class implementing the **lmbViewInterface** interface. A view stores a template name and a set of variables passed to the template.

Main lmbView methods:

* **render()** — abstract method that renders the template and returns the result.
* **set($name, $value)** and **with($name, $value)** — set a template variable.
* **get($name)** and **getVariables()** — return template variables.
* **setVariables($vars)** — set several variables at once.
* **setFormDatasource($form_name, $datasource)** and **getFormDatasource($form_name)** — bind a form datasource to the view.
* **setFormErrors($form_name, $error_list)** and **getFormErrors($form_name)** — bind a form error list to the view.

## View types

The package implements the following concrete views:

Class name | Extension | Purpose
-----------|-----------|-----------
lmbPHPView | .php | Plain PHP templates
lmbMacroView | .phtml | Macro language templates
lmbTwigView | .twig | Twig templates
lmbBlitzView | — | Blitz templates
lmbJsonView | — | JSON output
lmbDummyView | — | Stub (used in tests)

## Working with views through the toolkit

View tools are accessed through **lmbViewTools** (the toolkit package):

    $toolkit = lmbToolkit::instance();

    // set supported view types
    $toolkit->setSupportedViewTypes([
        '.php' => lmbPHPView::class,
        '.twig' => lmbTwigView::class,
    ]);

    // get supported template extensions
    $exts = $toolkit->getSupportedViewExtensions();

    // locate a template by alias
    $path = $toolkit->locateTemplateByAlias('page/view.php');

    // create a view by template name and render it
    $view = $toolkit->createViewByTemplate('page/view.php');
    echo $view->render();
