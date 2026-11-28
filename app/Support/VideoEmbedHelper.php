<?php

namespace App\Support;

/**
 * Helper class for handling video embeds and URLs.
 * Supports both regular URLs and iframe embed code.
 */
class VideoEmbedHelper
{
    /**
     * Check if a value is an iframe embed code.
     *
     * @param string $value The value to check
     * @return bool True if it's iframe embed code
     */
    public static function isIframe(string $value): bool
    {
        $trimmed = trim($value);
        if (empty($trimmed)) {
            return false;
        }

        $src = self::extractIframeSrc($trimmed);
        if ($src === null || ! self::isAllowedEmbedUrl($src)) {
            return false;
        }

        return stripos($trimmed, '<iframe') === 0
            || stripos($trimmed, '< iframe') === 0
            || (stripos($trimmed, '<div') === 0 && stripos($trimmed, '<script') !== false);
    }

    /**
     * Check if a value is a valid URL.
     *
     * @param string $value The value to check
     * @return bool True if it's a valid URL
     */
    public static function isUrl(string $value): bool
    {
        $trimmed = trim($value);
        return ! empty($trimmed)
            && filter_var($trimmed, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($trimmed, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    /**
     * Check if a value is a valid video source (URL or iframe).
     *
     * @param string $value The value to check
     * @return bool True if it's a valid video source
     */
    public static function isValidSource(string $value): bool
    {
        return self::isIframe($value)
            || self::isDirectVideoUrl($value)
            || self::normalizeEmbedUrl(trim($value)) !== null;
    }

    /**
     * Sanitize iframe embed code for safe display.
     * Extracts and returns the iframe tag safely.
     *
     * @param string $value The iframe code to sanitize
     * @return string|null The sanitized iframe code or null if invalid
     */
    public static function sanitizeIframe(string $value): ?string
    {
        $trimmed = trim($value);
        if (!self::isIframe($trimmed)) {
            return null;
        }

        // Extract the iframe tag up to and including the closing tag
        $src = self::extractIframeSrc($trimmed);
        if ($src !== null && self::isAllowedEmbedUrl($src)) {
            return '<iframe src="'.htmlspecialchars($src, ENT_QUOTES, 'UTF-8').'" allowfullscreen></iframe>';
        }

        return null;
    }

    /**
     * Extract src URL from iframe embed code.
     *
     * @param string $value The iframe code
     * @return string|null The src URL or null if not found
     */
    public static function extractIframeSrc(string $value): ?string
    {
        if (preg_match('/<\s*iframe\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/i', $value, $matches)) {
            return self::normalizeEmbedUrl(html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        // Aparat's official embed snippet wraps a player script in a div.
        if (preg_match('/<script\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/i', $value, $matches)) {
            return self::normalizeEmbedUrl(html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return self::normalizeEmbedUrl(trim($value));
    }

    public static function isDirectVideoUrl(string $value): bool
    {
        if (! self::isUrl($value)) {
            return false;
        }

        $path = strtolower((string) parse_url($value, PHP_URL_PATH));
        return (bool) preg_match('/\.(mp4|m4v|webm|mov|ogv)(?:$|\/)/', $path);
    }

    private static function normalizeEmbedUrl(string $value): ?string
    {
        if (! self::isUrl($value)) {
            return null;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        $path = (string) parse_url($value, PHP_URL_PATH);
        if (in_array($host, ['aparat.com', 'www.aparat.com'], true)) {
            if (preg_match('~^/embed/([a-zA-Z0-9_-]+)~', $path, $matches)
                || preg_match('~/videohash/([a-zA-Z0-9_-]+)~', $path, $matches)
                || preg_match('~^/v/([a-zA-Z0-9_-]+)~', $path, $matches)) {
                return 'https://www.aparat.com/video/video/embed/videohash/'.$matches[1].'/vt/frame';
            }
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'youtu.be'], true)) {
            $query = [];
            parse_str((string) parse_url($value, PHP_URL_QUERY), $query);
            $id = $host === 'youtu.be' ? trim($path, '/') : (string) ($query['v'] ?? '');
            if ($id !== '' && preg_match('/^[a-zA-Z0-9_-]{6,20}$/', $id)) {
                return 'https://www.youtube-nocookie.com/embed/'.$id;
            }
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('~^/(\d+)~', $path, $matches)) {
            return 'https://player.vimeo.com/video/'.$matches[1];
        }

        return self::isAllowedEmbedUrl($value) ? $value : null;
    }

    private static function isAllowedEmbedUrl(string $value): bool
    {
        if (! self::isUrl($value)) {
            return false;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        return in_array($host, [
            'aparat.com', 'www.aparat.com',
            'youtube.com', 'www.youtube.com', 'www.youtube-nocookie.com', 'youtu.be',
            'player.vimeo.com', 'vimeo.com',
        ], true);
    }
}
