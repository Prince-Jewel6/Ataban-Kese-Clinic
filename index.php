<?php
declare(strict_types=1);

/**
 * Convenience entry point for the project root.
 *
 * The real web root is the public/ directory. When the project is hosted inside
 * Apache's htdocs (for example http://localhost/clinic_management_system/) this
 * script forwards visitors to http://localhost/clinic_management_system/public/.
 */
$base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/.');
if ($base === '') {
    $base = '';
}
header('Location: ' . $base . '/public/', true, 302);
exit;
