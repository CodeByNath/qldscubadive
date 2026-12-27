<?php

namespace QSD\Platform\Modules\StudioHost\Website;

/**
 * WebsiteWriter — writes a checked website version as HTML and CSS, byte for
 * byte as WEX's `write-website.js` does. It decides nothing about the look and
 * checks nothing: only what `WebsiteVersion` has just accepted may come here.
 *
 * `$devices` is the media query of each device, from the release's `website.json`.
 */
final class WebsiteWriter
{
    private const ESCAPED = ['&' => '&#38;', '<' => '&#60;', '>' => '&#62;', '"' => '&#34;'];

    /** @param array<string, string> $devices @return array{html: string, css: string} */
    public static function part(\stdClass $part, array $devices): array
    {
        return [
            'html' => self::html($part->root),
            'css'  => self::perDevice($devices, static function (string $device) use ($part): array {
                $rules = [];
                foreach ($part->values as $value) {
                    if ($value->device === $device) {
                        // Three times, to count for more than the default each has in WEX's rules.
                        $rules[] = str_repeat("[data-wex-id=\"{$value->element}\"]", 3) . ' { ' . self::stated($value->set) . ' }';
                    }
                }

                return $rules;
            }),
        ];
    }

    /** @param array<string, string> $devices */
    public static function foundation(\stdClass $foundation, array $devices): string
    {
        $sets = [];
        foreach ($foundation->values as $value) {
            $sets[$value->device] = ':root { ' . self::stated($value->set) . ' }';
        }

        return (isset($sets['all']) ? $sets['all'] . "\n" : '')
            . self::perDevice($devices, static fn(string $device): array => [
                ...(isset($sets[$device]) ? [$sets[$device]] : []),
                ...array_map(
                    static fn(\stdClass $ink): string => "[data-wex-element][data-wex-{$device}-background=\"{$ink->background}\"] { --wex-template-ink: var(--wex-color-{$ink->ink}); }",
                    $foundation->inks
                ),
            ]);
    }

    /**
     * The hosts of a part's pictures, for the page's `img-src`. Only plain host
     * names: a picture's address may hold characters that mean something in a
     * security header. A picture from any other host does not load.
     *
     * @return string[]
     */
    public static function pictureHosts(\stdClass $node): array
    {
        $hosts = [];
        if ($node->tag === 'img' && preg_match('~^https://([a-z0-9.-]+(?::[0-9]+)?)(?:[/?#]|\z)~i', $node->attributes->src, $found) === 1) {
            $hosts[] = strtolower($found[1]);
        }
        foreach ($node->children as $child) {
            if ($child instanceof \stdClass) {
                array_push($hosts, ...self::pictureHosts($child));
            }
        }

        return array_values(array_unique($hosts));
    }

    private static function html(string|\stdClass $node): string
    {
        if (is_string($node)) {
            return strtr($node, self::ESCAPED);
        }
        $html = '<' . $node->tag;
        foreach ((array) $node->attributes as $name => $value) {
            $html .= $value === true ? " {$name}" : " {$name}=\"" . strtr($value, self::ESCAPED) . '"';
        }

        return $html . '>' . ($node->tag === 'img' ? '' : implode('', array_map(self::html(...), $node->children)) . "</{$node->tag}>");
    }

    private static function stated(\stdClass $set): string
    {
        $stated = [];
        foreach ((array) $set as $name => $value) {
            $stated[] = "{$name}: {$value};";
        }

        return implode(' ', $stated);
    }

    /** @param array<string, string> $devices @param \Closure(string): string[] $rulesFor */
    private static function perDevice(array $devices, \Closure $rulesFor): string
    {
        $css = '';
        foreach (WebsiteVersion::DEVICES as $device) {
            $rules = $rulesFor($device);
            if ($rules !== []) {
                $css .= "@media {$devices[$device]} {\n" . implode("\n", $rules) . "\n}\n";
            }
        }

        return $css;
    }
}
