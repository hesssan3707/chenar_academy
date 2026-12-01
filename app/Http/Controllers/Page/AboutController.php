<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $about = [
            'title' => 'درباره چنار آکادمی',
            'subtitle' => 'آموزش هدفمند برای دانشگاه، مدرسه و مسیر حرفه‌ای',
            'body' => "چنار آکادمی یک پلتفرم آموزشی برای ارائه‌ی جزوه‌ها و ویدیوهای کاربردی است.\n\nهدف ما ساده است: یادگیری را سریع‌تر، قابل فهم‌تر و در دسترس‌تر کنیم.",
            'trust_embed' => '',
            'medals_embed' => '',
        ];

        if (Schema::hasTable('settings')) {
            $setting = Setting::query()->where('key', 'page.about')->first();

            if ($setting && is_array($setting->value)) {
                $value = $setting->value;

                foreach (['title', 'subtitle', 'body'] as $key) {
                    if (isset($value[$key]) && is_string($value[$key]) && $value[$key] !== '') {
                        $about[$key] = $value[$key];
                    }
                }

                foreach (['trust_embed', 'medals_embed'] as $key) {
                    if (isset($value[$key]) && is_string($value[$key])) {
                        $about[$key] = $this->sanitizeImageLinks($value[$key]);
                    }
                }
            }
        }

        return view('pages.about', [
            'about' => $about,
        ]);
    }

    private function sanitizeImageLinks(string $markup): string
    {
        if (trim($markup) === '') {
            return '';
        }

        $previousErrorState = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML(
            '<!DOCTYPE html><html><body>' . $markup . '</body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        if (! $loaded) {
            return '';
        }

        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $renderChildren = null;
        $renderNode = null;

        $renderChildren = static function (\DOMNode $node) use (&$renderNode): string {
            $html = '';
            foreach ($node->childNodes as $child) {
                $html .= $renderNode($child);
            }

            return $html;
        };

        $renderNode = static function (\DOMNode $node) use (&$renderNode, $renderChildren, $escape): string {
            if ($node instanceof \DOMText) {
                return $escape($node->nodeValue ?? '');
            }

            if (! $node instanceof \DOMElement) {
                return '';
            }

            $tag = strtolower($node->tagName);
            if ($tag === 'img') {
                $src = trim($node->getAttribute('src'));
                if (! self::isSafeEmbedUrl($src)) {
                    return '';
                }

                $attributes = ' src="' . $escape($src) . '" alt="' . $escape($node->getAttribute('alt')) . '"';
                foreach (['title', 'width', 'height'] as $name) {
                    $value = trim($node->getAttribute($name));
                    if ($value !== '' && ($name === 'title' || ctype_digit($value))) {
                        $attributes .= ' ' . $name . '="' . $escape($value) . '"';
                    }
                }

                return '<img' . $attributes . ' loading="lazy" decoding="async">';
            }

            if ($tag === 'a') {
                $href = trim($node->getAttribute('href'));
                $content = $renderChildren($node);
                if (! self::isSafeEmbedUrl($href)) {
                    return $content;
                }

                return '<a href="' . $escape($href) . '" target="_blank" rel="noopener noreferrer">' . $content . '</a>';
            }

            if (in_array($tag, ['div', 'span', 'p', 'br'], true)) {
                if ($tag === 'br') {
                    return '<br>';
                }

                $content = $renderChildren($node);
                return '<' . $tag . '>' . $content . '</' . $tag . '>';
            }

            return '';
        };

        return $renderChildren($body);
    }

    private static function isSafeEmbedUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && ! empty($parts['host']);
    }
}
