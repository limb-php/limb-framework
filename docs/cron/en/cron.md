# CRON package

The CRON package provides an infrastructure for creating periodic tasks (cron jobs).

## Job. The CronJob class

The base class for a job is the abstract **CronJob** class with a single **run()** method that performs the actual job work.

    class MyJob extends CronJob
    {
        function run()
        {
            // ... job logic
        }
    }

## Built-in jobs

* **CleanTempFileStorageJob** — cleans the temporary file storage directory from expired files (by file time-to-live).

## Logging. The CronJobLogger class

**CronJobLogger** records job execution progress into the `cron_job_log` table. The following statuses are supported: START, SUCCESS, ERROR, EXCEPTION, CONFLICT.

    $logger = new CronJobLogger('path/to/MyJob.php');
    $logger->makeStartRecord();

    // ... job execution

    $logger->makeEndRecord(null); // SUCCESS

## Configuration

Temporary file storage settings are defined in `common.conf.php` in the `temp_file_storage` section:

* **store_rules.path** — temporary files directory path;
* **file_ttl** — file time-to-live in seconds;
* **max_file_size** — maximum file size.
