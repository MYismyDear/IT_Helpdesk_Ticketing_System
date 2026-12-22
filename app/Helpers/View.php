<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

/**
 * PHP view template renderer with layout support and strict CSP nonce propagation.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], string $layout = 'layouts/app'): string
    {
        $content = self::renderStandalone($template, $data);

        if ($layout === '') {
            return $content;
        }

        $layoutData = array_merge($data, [
            'content' => $content,
            'cspNonce' => $data['cspNonce'] ?? ($GLOBALS['csp_nonce'] ?? ''),
            'flashes' => $data['flashes'] ?? Session::consumeFlashes(),
        ]);

        return self::renderStandalone($layout, $layoutData);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function renderStandalone(string $template, array $data = []): string
    {
        $cleanTemplate = str_replace(['..', '\\'], ['', '/'], trim($template, '/'));
        $viewPath = dirname(__DIR__, 2) . '/views/' . $cleanTemplate . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException("View template not found: {$cleanTemplate}");
        }

        $data['cspNonce'] = $data['cspNonce'] ?? ($GLOBALS['csp_nonce'] ?? '');

        ob_start();
        extract($data, EXTR_SKIP);
        require $viewPath;
        $output = ob_get_clean();

        return is_string($output) ? $output : '';
    }
}
