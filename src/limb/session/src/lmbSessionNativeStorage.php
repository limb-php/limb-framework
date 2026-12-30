<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\session\src;

/**
 * Stores session data in PHP native session files (sess_<id>) using
 * session.save_path settings. It keeps the native session file format,
 * locking and garbage collection semantics while being usable as an
 * ordinary lmbSessionStorageInterface implementation.
 *
 * @see lmbSessionStartupFilter
 * @version $Id: lmbSessionNativeStorage.php 7486 2009-01-26 19:13:20Z
 * @package session
 */
class lmbSessionNativeStorage implements lmbSessionStorageInterface
{
    /**
     * Optional maximum session lifetime passed by the initializer.
     */
    protected ?int $max_lifetime = null;

    /**
     * Save path explicitly passed to the constructor (mainly for tests/DI).
     */
    protected ?string $configured_save_path = null;

    protected string $save_path = '';
    protected string $session_name = '';
    protected int $path_depth = 0;
    protected int $path_mode = 0777;

    /**
     * @var resource|null
     */
    protected $handle = null;
    protected ?string $active_id = null;

    /**
     * @param ?int $max_lifetime maximum session lifetime
     * @param ?string $save_path explicit save path override; session.save_path is used when omitted
     */
    function __construct(?int $max_lifetime = null, ?string $save_path = null)
    {
        if ($max_lifetime !== null && $max_lifetime > 0)
            $this->max_lifetime = $max_lifetime;

        if ($save_path !== null && $save_path !== '')
            $this->configured_save_path = $save_path;
    }

    /**
     * Opens session storage.
     * @param string $path save path supplied by PHP (session.save_path)
     * @param string $name session name
     */
    function open(string $path, string $name): bool
    {
        $this->close();
        $this->session_name = $name;

        if ($this->configured_save_path !== null)
            $path = $this->configured_save_path;
        elseif (trim($path) === '')
            $path = (string)ini_get('session.save_path');

        if (trim($path) === '')
            $path = sys_get_temp_dir();

        [$path, $this->path_depth, $this->path_mode] = $this->_parseSavePath($path);

        if (!is_dir($path))
            return false;

        $this->save_path = rtrim($path, '/\\');
        if ($this->save_path === '')
            $this->save_path = DIRECTORY_SEPARATOR;

        return true;
    }

    /**
     * Closes the currently opened session file and releases its lock.
     */
    function close(): bool
    {
        if (is_resource($this->handle)) {
            @flock($this->handle, LOCK_UN);
            @fclose($this->handle);
        }

        $this->handle = null;
        $this->active_id = null;

        return true;
    }

    /**
     * Reads session data. A missing session file produces an empty string,
     * as required by PHP's session handler contract.
     */
    function read(string $id): string|false
    {
        if (!$this->_openSessionFile($id))
            return false;

        if (rewind($this->handle) === false)
            return false;

        $data = stream_get_contents($this->handle);

        return $data === false ? false : $data;
    }

    /**
     * Writes session data into the locked session file.
     */
    function write(string $id, string $data): bool
    {
        if (!$this->_openSessionFile($id))
            return false;

        if (!ftruncate($this->handle, 0) || rewind($this->handle) === false)
            return false;

        $length = strlen($data);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($this->handle, substr($data, $written));
            if ($result === false || $result === 0)
                return false;

            $written += $result;
        }

        return fflush($this->handle);
    }

    /**
     * Destroys the session file.
     */
    function destroy(string $id): bool
    {
        if (!$this->_isValidId($id))
            return false;

        if ($this->active_id === $id)
            $this->close();

        $file = $this->_getSessionFile($id);
        if (!file_exists($file))
            return true;

        return @unlink($file);
    }

    /**
     * Garbage-collects expired session files.
     */
    function gc(?int $max_lifetime = null): int|false
    {
        if ($max_lifetime === null)
            $max_lifetime = $this->max_lifetime ?? (int)ini_get('session.gc_maxlifetime');

        // A zero/negative lifetime must not remove every session.
        if ($max_lifetime <= 0)
            return 0;

        if ($this->save_path === '' || !is_dir($this->save_path))
            return false;

        $expired_before = time() - $max_lifetime;
        $active_file = $this->active_id !== null ? $this->_getSessionFile($this->active_id) : null;

        return $this->_gcDirectory($this->save_path, 0, $expired_before, $active_file);
    }

    /**
     * Opens and exclusively locks the session file, keeping the lock until
     * write/close/destroy is called.
     */
    protected function _openSessionFile(string $id): bool
    {
        if (!$this->_isValidId($id) || $this->save_path === '')
            return false;

        if ($this->active_id === $id && is_resource($this->handle))
            return true;

        $this->close();

        $file = $this->_getSessionFile($id);
        $dir = dirname($file);

        if (!is_dir($dir) && !@mkdir($dir, $this->path_mode, true) && !is_dir($dir))
            return false;

        $is_new = !file_exists($file);
        $handle = @fopen($file, 'c+b');
        if ($handle === false)
            return false;

        if (!@flock($handle, LOCK_EX)) {
            fclose($handle);
            return false;
        }

        if ($is_new)
            @chmod($file, 0600);

        $this->handle = $handle;
        $this->active_id = $id;

        return true;
    }

    protected function _isValidId(string $id): bool
    {
        return $id !== ''
            && strlen($id) <= 128
            && preg_match('/^[a-zA-Z0-9,-]+$/', $id) === 1;
    }

    protected function _getSessionFile(string $id): string
    {
        $path = $this->save_path;

        if ($this->path_depth > 0) {
            $depth = min($this->path_depth, strlen($id));
            for ($i = 0; $i < $depth; $i++)
                $path .= DIRECTORY_SEPARATOR . $id[$i];
        }

        return $path . DIRECTORY_SEPARATOR . 'sess_' . $id;
    }

    /**
     * Parses both "/path" and native "N;MODE;/path" save path formats.
     *
     * @return array{0:string,1:int,2:int}
     */
    protected function _parseSavePath(string $path): array
    {
        $depth = 0;
        $mode = 0777;
        $path = trim($path);

        if (preg_match('/^(\d+);(?:(\d+);)?(.+)$/', $path, $matches)) {
            $depth = (int)$matches[1];
            if (isset($matches[2]) && $matches[2] !== '')
                $mode = (int)octdec($matches[2]);
            $path = $matches[3];
        }

        return [$path, $depth, $mode ?: 0777];
    }

    protected function _gcDirectory(string $dir, int $level, int $expired_before, ?string $active_file): int|false
    {
        $handle = @opendir($dir);
        if ($handle === false)
            return false;

        $deleted = 0;

        while (($entry = readdir($handle)) !== false) {
            if ($entry === '.' || $entry === '..')
                continue;

            $path = $dir . DIRECTORY_SEPARATOR . $entry;

            if ($level < $this->path_depth) {
                if (is_dir($path) && !is_link($path)) {
                    $sub = $this->_gcDirectory($path, $level + 1, $expired_before, $active_file);
                    if ($sub === false) {
                        closedir($handle);
                        return false;
                    }
                    $deleted += $sub;
                }
                continue;
            }

            if (strncmp($entry, 'sess_', 5) !== 0 || !is_file($path) || is_link($path))
                continue;

            if ($active_file !== null && $path === $active_file)
                continue;

            $mtime = @filemtime($path);
            if ($mtime !== false && $mtime <= $expired_before && @unlink($path))
                $deleted++;
        }

        closedir($handle);

        return $deleted;
    }
}
