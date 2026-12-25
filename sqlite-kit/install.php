<?php
// php sqlite-kit/install.php [path-to-student-project]
function fail(string $message): void
{
    fwrite(STDERR, $message);
    exit(1);
}
if (PHP_VERSION_ID < 80000) {
    fail("PHP 8.0 or newer is required.\n");
}
$target = realpath($argv[1] ?? dirname(__DIR__));
if ($target === false || !is_dir($target)) {
    fail("Project directory not found.\n");
}
$backup = $target . DIRECTORY_SEPARATOR . '.sqlite-backup';
$destination = $target . DIRECTORY_SEPARATOR . 'sqlite-local';
if (file_exists($backup) || file_exists($destination)) {
    fail("Installation stopped: .sqlite-backup or sqlite-local already exists. Nothing was changed.\n");
}
$files = ['connect.php', 'view/home.php', 'view/login.php', 'view/register.php', 'view/tutor-profile.php', 'view/tutor/show.php'];
$known = ['query', 'error', 'prepare', 'stmt_bind_param', 'stmt_execute', 'stmt_get_result', 'fetch_assoc', 'stmt_close', 'stmt_error', 'insert_id', 'num_rows', 'report', 'set_charset'];
$updated = [];
// Do not silently leave database calls in other application files untouched.
$iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
    static function (SplFileInfo $entry): bool {
        return !$entry->isDir() || !in_array($entry->getFilename(), ['.git', 'sqlite-kit', 'sqlite-local', '.sqlite-backup'], true);
    }
));
foreach ($iterator as $entry) {
    if (!$entry->isFile() || strtolower($entry->getExtension()) !== 'php') { continue; }
    $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($target) + 1));
    if (in_array($relative, $files, true)) { continue; }
    $contents = file_get_contents($entry->getPathname());
    if ($contents === false) { fail("Could not read $relative. Nothing was changed.\n"); }
    foreach (token_get_all($contents) as $token) {
        if (is_array($token) && $token[0] === T_STRING && preg_match('/^mysqli_/i', $token[1])) {
            fail("Database call {$token[1]} in unexpected file $relative. Nothing was changed.\n");
        }
    }
}
foreach ($files as $file) {
    $path = $target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    if (!is_file($path) || !is_readable($path)) {
        fail("Missing or unreadable file: $path\nNothing was changed.\n");
    }
    $original = file_get_contents($path);
    if ($original === false) {
        fail("Could not read: $path\nNothing was changed.\n");
    }
    $tokens = token_get_all($original);
    $out = '';
    foreach ($tokens as $token) {
        if (is_array($token)) {
            $value = $token[1];
            if ($token[0] === T_STRING && preg_match('/^mysqli_([a-z_]+)$/i', $value, $m)) {
                if ($file !== 'connect.php' && !in_array(strtolower($m[1]), $known, true)) {
                    fail("Unsupported mysqli call $value in $file. Nothing was changed.\n");
                }
                $value = 'tutor_sqlite_' . strtolower($m[1]);
            }
            $out .= $value;
        } else {
            $out .= $token;
        }
    }
    $updated[$file] = $file === 'connect.php' ? file_get_contents(__DIR__ . '/connect.php') : $out;
}
if (!extension_loaded('pdo_sqlite') || !extension_loaded('mbstring')) {
    fail("Enable PHP extensions pdo_sqlite and mbstring first; nothing was changed. See sqlite-kit/README.md.\n");
}
if (!mkdir($backup, 0777, true) || !mkdir($destination, 0777, true)) {
    fail("Could not create installation folders.\n");
}
foreach ($files as $file) {
    $path = $target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    $saved = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    if (!is_dir(dirname($saved))) { mkdir(dirname($saved), 0777, true); }
    if (!copy($path, $saved)) { fail("Could not back up $file. No application files were changed.\n"); }
}
foreach (['adapter.php', 'schema.sql'] as $file) {
    if (!copy(__DIR__ . DIRECTORY_SEPARATOR . $file, $destination . DIRECTORY_SEPARATOR . $file)) {
        fail("Could not copy $file. Original application files are in .sqlite-backup.\n");
    }
}
foreach ($updated as $file => $content) {
    if (file_put_contents($target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file), $content) === false) {
        fail("Could not update $file. Restore original files from .sqlite-backup.\n");
    }
}
echo "SQLite installed in $target\nOriginal files: $backup\nRun: php -S 127.0.0.1:8000 index.php\n";
