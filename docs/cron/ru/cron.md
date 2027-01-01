# Пакет CRON

Пакет CRON предоставляет инфраструктуру для создания периодических задач (cron-задач).

## Задача. Класс CronJob

Базовым классом задачи является абстрактный класс **CronJob** с единственным методом **run()**, который выполняет полезную работу задачи.

    class MyJob extends CronJob
    {
        function run()
        {
            // ... логика задачи
        }
    }

## Готовые задачи

* **CleanTempFileStorageJob** — очищает каталог временного хранения файлов от устаревших файлов (по времени жизни файла).

## Журналирование. Класс CronJobLogger

**CronJobLogger** записывает ход выполнения задачи в таблицу `cron_job_log`. Поддерживаются статусы: START, SUCCESS, ERROR, EXCEPTION, CONFLICT.

    $logger = new CronJobLogger('path/to/MyJob.php');
    $logger->makeStartRecord();

    // ... выполнение задачи

    $logger->makeEndRecord(null); // SUCCESS

## Конфигурация

Настройки хранения временных файлов задаются в `common.conf.php` в секции `temp_file_storage`:

* **store_rules.path** — путь к каталогу временных файлов;
* **file_ttl** — время жизни файла в секундах;
* **max_file_size** — максимальный размер файла.
