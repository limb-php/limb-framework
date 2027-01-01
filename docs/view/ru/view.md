# Пакет VIEW

Пакет VIEW предоставляет абстракцию «представления» (view) и инфраструктуру для рендеринга шаблонов разных типов.

## Представление. Класс lmbView

Базовым классом всех представлений является абстрактный класс **lmbView**, реализующий интерфейс **lmbViewInterface**. Представление хранит имя шаблона и набор переменных, передаваемых в шаблон.

Основные методы lmbView:

* **render()** — абстрактный метод, выполняет рендеринг шаблона и возвращает результат.
* **set($name, $value)** и **with($name, $value)** — задаёт переменную шаблона.
* **get($name)** и **getVariables()** — возвращает переменные шаблона.
* **setVariables($vars)** — задаёт сразу несколько переменных.
* **setFormDatasource($form_name, $datasource)** и **getFormDatasource($form_name)** — привязывает источник данных формы к представлению.
* **setFormErrors($form_name, $error_list)** и **getFormErrors($form_name)** — привязывает список ошибок формы к представлению.

## Типы представлений

В пакете реализованы следующие конкретные представления:

Имя класса | Расширение | Назначение
-----------|-----------|-----------
lmbPHPView | .php | Обычные PHP-шаблоны
lmbMacroView | .phtml | Шаблоны на языке Macro
lmbTwigView | .twig | Шаблоны Twig
lmbBlitzView | — | Шаблоны Blitz
lmbJsonView | — | Отдача данных в формате JSON
lmbDummyView | — | Заглушка (используется в тестах)

## Работа с представлениями через toolkit

Доступ к инструментам представлений осуществляется через **lmbViewTools** (пакет toolkit):

    $toolkit = lmbToolkit::instance();

    // задать поддерживаемые типы представлений
    $toolkit->setSupportedViewTypes([
        '.php' => lmbPHPView::class,
        '.twig' => lmbTwigView::class,
    ]);

    // получить список расширений шаблонов
    $exts = $toolkit->getSupportedViewExtensions();

    // найти шаблон по алиасу
    $path = $toolkit->locateTemplateByAlias('page/view.php');

    // создать представление по имени шаблона и отрендерить
    $view = $toolkit->createViewByTemplate('page/view.php');
    echo $view->render();
