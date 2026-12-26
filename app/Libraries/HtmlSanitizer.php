<?php

namespace App\Libraries;

/**
 * Menyaring HTML berita dan pengumuman sebelum ditampilkan: hanya tag dan atribut yang
 * dihasilkan editor (Quill) yang diteruskan. Hasilnya disusun ulang dari nol, jadi apa
 * pun yang tidak dikenali tidak pernah ikut tertulis.
 */
class HtmlSanitizer
{
    private const TAGS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'sub', 'sup', 'span', 'div', 'ol', 'ul', 'li', 'blockquote', 'pre', 'code', 'a', 'img', 'iframe',
    ];

    /** Dibuang beserta isinya. Tag tak dikenal selain ini hanya dilepas bungkusnya. */
    private const DROP = [
        'script', 'style', 'template', 'noscript', 'object', 'embed', 'svg', 'math',
        'textarea', 'select', 'title', 'xmp', 'plaintext', 'noembed', 'noframes',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '</head><body><div>' . $html . '</div></body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body    = $document->getElementsByTagName('body')->item(0);
        $wrapper = $body?->firstChild;
        if (!$wrapper) {
            return '';
        }

        // Isi pembungkus, lalu apa pun yang lolos ke luar karena ada </div> berlebih.
        $output = self::children($wrapper);
        for ($node = $wrapper->nextSibling; $node; $node = $node->nextSibling) {
            $output .= self::node($node);
        }

        return $output;
    }

    private static function children(\DOMNode $parent): string
    {
        $output = '';
        foreach ($parent->childNodes as $child) {
            $output .= self::node($child);
        }

        return $output;
    }

    private static function node(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return self::escape($node->data);
        }
        if (!$node instanceof \DOMElement) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }
        if (!in_array($tag, self::TAGS, true)) {
            return self::children($node);
        }

        $attributes = self::attributes($tag, $node);
        // Gambar atau video tanpa sumber yang sah tidak ada gunanya.
        if (($tag === 'img' || $tag === 'iframe') && !isset($attributes['src'])) {
            return '';
        }

        $open = '<' . $tag;
        foreach ($attributes as $name => $value) {
            $open .= ' ' . $name . '="' . self::escape($value) . '"';
        }
        $open .= '>';

        if ($tag === 'br' || $tag === 'img') {
            return $open;
        }

        return $open . ($tag === 'iframe' ? '' : self::children($node)) . '</' . $tag . '>';
    }

    private static function attributes(string $tag, \DOMElement $element): array
    {
        $attributes = [];

        $classes = preg_grep('/^ql-[a-z0-9-]+$/', preg_split('/\s+/', $element->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY));
        if ($classes) {
            $attributes['class'] = implode(' ', $classes);
        }

        $styles = [];
        foreach (explode(';', $element->getAttribute('style')) as $declaration) {
            if (preg_match('/^\s*(color|background-color|text-align)\s*:\s*(#[0-9a-f]{3,8}|rgba?\([0-9.,%\s]+\)|[a-z]+)\s*$/i', $declaration, $match)) {
                $styles[] = strtolower($match[1]) . ': ' . $match[2];
            }
        }
        if ($styles) {
            $attributes['style'] = implode('; ', $styles) . ';';
        }

        if ($tag === 'a') {
            $href = trim($element->getAttribute('href'));
            if (self::allowedAddress($href, 'https?|mailto|tel')) {
                $attributes['href'] = $href;
                if ($element->getAttribute('target') === '_blank') {
                    $attributes['target'] = '_blank';
                    $attributes['rel']    = 'noopener noreferrer';
                }
            }
        }

        if ($tag === 'img') {
            $src = trim($element->getAttribute('src'));
            // Editor menyimpan gambar sisipan sebagai data:image di dalam isi.
            if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$#i', $src) || self::allowedAddress($src, 'https?')) {
                $attributes['src'] = $src;
            }
            $attributes['alt'] = $element->getAttribute('alt');
            foreach (['width', 'height'] as $size) {
                if (preg_match('/^\d{1,4}%?$/', $element->getAttribute($size))) {
                    $attributes[$size] = $element->getAttribute($size);
                }
            }
        }

        if ($tag === 'iframe') {
            // Sama dengan yang diizinkan CSP: hanya sematan YouTube.
            if (preg_match('#^(?:https?:)?//www\.youtube\.com/embed/([\w-]+(?:\?[^\s"\'<>]*)?)$#i', trim($element->getAttribute('src')), $match)) {
                $attributes['src']             = 'https://www.youtube.com/embed/' . $match[1];
                $attributes['frameborder']     = '0';
                $attributes['allowfullscreen'] = 'true';
            }
        }

        return $attributes;
    }

    /** Alamat relatif, atau berskema yang ada di daftar. */
    private static function allowedAddress(string $address, string $schemes): bool
    {
        if ($address === '' || preg_match('/[\x00-\x1F\x7F]/', $address)) {
            return false;
        }

        return !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $address) || preg_match('#^(?:' . $schemes . '):#i', $address);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
