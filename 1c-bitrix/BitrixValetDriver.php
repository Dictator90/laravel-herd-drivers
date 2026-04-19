<?php

namespace Valet\Drivers\Custom;

use Valet\Drivers\BasicValetDriver;

class BitrixValetDriver extends BasicValetDriver
{
    /**
     * Determine if the driver serves the request (1C-Bitrix «Управление сайтом»).
     */
    public function serves(string $sitePath, string $siteName, string $uri): bool
    {
        $hasKernel = file_exists($sitePath.'/bitrix/modules/main/include.php')
            || file_exists($sitePath.'/bitrix/modules/main/start.php')
            || file_exists($sitePath.'/bitrix/routing_index.php');

        $hasRootIndex = file_exists($sitePath.'/index.php');

        return $hasKernel && $hasRootIndex;
    }

    /**
     * Paths relative to site root for Herd Log Viewer.
     *
     * @return array<int, string>
     */
    public function logFilesPaths(): array
    {
        return [
            '/bitrix/modules/error.log',
            '/bitrix/php_interface/error.log',
            '/upload/logs',
        ];
    }

    /**
     * Bitrix ЧПУ: не использовать корневой index.php для несуществующих путей (иначе всегда главная).
     * Порядок как в .htaccess: реальный файл → только для «/» корневой index.php → routing_index.php → urlrewrite.php.
     */
    public function frontControllerPath(string $sitePath, string $siteName, string $uri): ?string
    {
        $uri = $uri === '' ? '/' : $uri;
        $pathOnly = rtrim($uri, '/') ?: '/';

        if ($pathOnly !== '/') {
            $full = $sitePath.$pathOnly;
            if ($this->isActualFile($full)) {
                return $this->assignScript($full, $pathOnly, $sitePath);
            }

            $indexInDir = $sitePath.$pathOnly.'/index.php';
            if ($this->isActualFile($indexInDir)) {
                return $this->assignScript($indexInDir, $pathOnly.'/index.php', $sitePath);
            }
        } else {
            $rootIndex = $sitePath.'/index.php';
            if ($this->isActualFile($rootIndex)) {
                return $this->assignScript($rootIndex, '/index.php', $sitePath);
            }
        }

        $routing = $sitePath.'/bitrix/routing_index.php';
        if ($this->isActualFile($routing)) {
            return $this->assignScript($routing, '/bitrix/routing_index.php', $sitePath);
        }

        $urlrewrite = $sitePath.'/bitrix/urlrewrite.php';
        if ($this->isActualFile($urlrewrite)) {
            return $this->assignScript($urlrewrite, '/bitrix/urlrewrite.php', $sitePath);
        }

        $fallback = $sitePath.'/index.php';

        return $this->isActualFile($fallback)
            ? $this->assignScript($fallback, '/index.php', $sitePath)
            : null;
    }

    private function assignScript(string $path, string $scriptName, string $sitePath): string
    {
        $_SERVER['SCRIPT_FILENAME'] = $path;
        $_SERVER['SCRIPT_NAME'] = $scriptName;
        $_SERVER['DOCUMENT_ROOT'] = $sitePath;

        return $path;
    }

    /**
     * Site Manager overview: main module version from install/version.php.
     */
    public function siteInformation(string $sitePath, string $phpBinary): array
    {
        $versionFile = $sitePath.'/bitrix/modules/main/classes/general/version.php';
        $version = null;

        if (file_exists($versionFile) && require($versionFile)) {
            /** @noinspection PhpUndefinedVariableInspection */
            $version = SM_VERSION;
        }

        return [
            'Bitrix' => [
                'Core version' => $version ?? 'unknown',
                'Site path' => $sitePath,
            ],
        ];
    }
}
