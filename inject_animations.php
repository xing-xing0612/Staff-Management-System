<?php
/**
 * Script to automatically inject the animations.css link into the <head> of all UI PHP files.
 */

$dir = __DIR__;
$files = scandir($dir);
$injected_count = 0;

$injection_string = '    <link rel="stylesheet" href="assets/styles/animations.css">' . PHP_EOL;

foreach ($files as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) === 'php' && is_file($dir . '/' . $file)) {
        
        // Skip this script itself and non-UI files
        if ($file === 'inject_animations.php' || $file === 'config.php' || $file === 'logout.php' || $file === 'get_avatar.php') {
            continue;
        }

        $filepath = $dir . '/' . $file;
        $content = file_get_contents($filepath);
        
        // Check if the file has a </head> tag and doesn't already have animations.css
        if (stripos($content, '</head>') !== false && stripos($content, 'animations.css') === false) {
            
            // Inject right before </head>
            $new_content = preg_replace('/(<\/head>)/i', $injection_string . '$1', $content);
            
            if ($new_content !== null && $new_content !== $content) {
                file_put_contents($filepath, $new_content);
                echo "Injected animations.css into: $file\n";
                $injected_count++;
            }
        }
    }
}

echo "Total files injected: $injected_count\n";
?>
