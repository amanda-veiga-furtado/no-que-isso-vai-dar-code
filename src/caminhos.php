<?php

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
$srcPosition = strpos($scriptName, '/src/');

if ($srcPosition !== false) {
    $appBaseUrl = substr($scriptName, 0, $srcPosition);
} else {
    $appBaseUrl = rtrim(dirname($scriptName), '/');
}

$appBaseUrl = $appBaseUrl === '' ? '' : '/' . ltrim($appBaseUrl, '/');
$appSrcUrl = $appBaseUrl . '/src';
$appImagesUrl = $appBaseUrl . '/images';

function caminho_app(string $path = '', string $base = 'src'): string
{
    global $appBaseUrl, $appSrcUrl, $appImagesUrl;

    $path = '/' . ltrim($path, '/');

    if ($base === 'images') {
        return $appImagesUrl . $path;
    }

    if ($base === 'project') {
        return $appBaseUrl . $path;
    }

    return $appSrcUrl . $path;
}
