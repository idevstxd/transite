<?php
/**
 * Resolve theme accent / hover colors for portal + Transite /apply UI.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Theme_Colors {

    const DEFAULT_ACCENT = '#0073aa';
    const DEFAULT_APPLY_PRIMARY = '#2563eb';
    const DEFAULT_ON_ACCENT = '#ffffff';

    /**
     * @return array{accent: string, accent_hover: string, on_accent: string}
     */
    public static function get_brand_colors() {
        $colors = array(
            'accent' => '',
            'accent_hover' => '',
            'on_accent' => self::DEFAULT_ON_ACCENT,
        );

        $palette_accent = self::get_palette_color('accent');
        $palette_hover = self::get_palette_color(array('accent-hover', 'accent_hover', 'hover'));

        if ($palette_accent !== '') {
            $colors['accent'] = $palette_accent;
        }
        if ($palette_hover !== '') {
            $colors['accent_hover'] = $palette_hover;
        }

        if ($colors['accent'] === '') {
            $colors['accent'] = self::first_theme_mod_color(
                apply_filters(
                    'wptran_theme_accent_theme_mod_keys',
                    array(
                        'accent_color',
                        'fl-accent',
                        'fl-accent-color',
                        'theme_accent_color',
                        'accent',
                    )
                )
            );
        }

        if ($colors['accent_hover'] === '') {
            $colors['accent_hover'] = self::first_theme_mod_color(
                apply_filters(
                    'wptran_theme_accent_hover_theme_mod_keys',
                    array(
                        'accent_hover_color',
                        'fl-accent-hover',
                        'fl-accent-hover-color',
                        'theme_accent_hover_color',
                        'accent_hover',
                        'hover_color',
                    )
                )
            );
        }

        $colors = apply_filters('wptran_theme_brand_colors', $colors);

        $colors['accent'] = self::sanitize_color($colors['accent']);
        $colors['accent_hover'] = self::sanitize_color($colors['accent_hover']);
        $colors['on_accent'] = self::sanitize_color($colors['on_accent']) ?: self::DEFAULT_ON_ACCENT;

        return $colors;
    }

    /**
     * :root brand variables for portal + lead shortcode.
     */
    public static function get_root_css() {
        $colors = self::get_brand_colors();
        $accent = $colors['accent'] !== ''
            ? $colors['accent']
            : 'var(--wp--preset--color--accent, ' . self::DEFAULT_ACCENT . ')';

        $lines = array(
            ':root {',
            '  --wptran-accent: ' . esc_attr($accent) . ';',
            '  --wptran-on-accent: ' . esc_attr($colors['on_accent']) . ';',
        );

        if ($colors['accent_hover'] !== '') {
            $lines[] = '  --wptran-accent-hover: ' . esc_attr($colors['accent_hover']) . ';';
        }

        $lines[] = '}';

        return implode("\n", $lines);
    }

    /**
     * Scoped overrides for Transite bundle on #wptran-apply-root (load after Vite CSS).
     */
    public static function get_apply_root_css() {
        $colors = self::get_brand_colors();
        $fallback_accent = $colors['accent'] !== '' ? $colors['accent'] : self::DEFAULT_APPLY_PRIMARY;

        $accent_chain = 'var(--wptran-accent, var(--wp--preset--color--accent, ' . $fallback_accent . '))';
        $hover_chain = $colors['accent_hover'] !== ''
            ? 'var(--wptran-accent-hover)'
            : 'color-mix(in srgb, var(--primary) 88%, #000 12%)';

        return implode(
            "\n",
            array(
                '#wptran-apply-root {',
                '  --primary: ' . $accent_chain . ';',
                '  --ring: ' . $accent_chain . ';',
                '  --sidebar-primary: ' . $accent_chain . ';',
                '  --primary-foreground: var(--wptran-on-accent, ' . esc_attr(self::DEFAULT_ON_ACCENT) . ');',
                '  --wptran-accent-hover-effective: ' . $hover_chain . ';',
                '}',
                '#wptran-apply-root .bg-primary {',
                '  background-color: var(--primary) !important;',
                '}',
                '#wptran-apply-root .hover\\:bg-primary\\/90:hover {',
                '  background-color: var(--wptran-accent-hover-effective) !important;',
                '}',
                '#wptran-apply-root .hover\\:bg-primary\\/95:hover {',
                '  background-color: var(--wptran-accent-hover-effective) !important;',
                '}',
                '#wptran-apply-root .border-primary\\/30 {',
                '  border-color: color-mix(in srgb, var(--primary) 30%, transparent) !important;',
                '}',
                '#wptran-apply-root .bg-primary\\/10 {',
                '  background-color: color-mix(in srgb, var(--primary) 10%, transparent) !important;',
                '}',
                '#wptran-apply-root .bg-primary\\/5 {',
                '  background-color: color-mix(in srgb, var(--primary) 5%, transparent) !important;',
                '}',
                '#wptran-apply-root .text-primary {',
                '  color: var(--primary) !important;',
                '}',
                '#wptran-apply-root .border-primary\\/25 {',
                '  border-color: color-mix(in srgb, var(--primary) 25%, transparent) !important;',
                '}',
            )
        );
    }

    /**
     * @param string|string[] $slugs
     */
    private static function get_palette_color($slugs) {
        if (!function_exists('wp_get_global_settings')) {
            return '';
        }

        $settings = wp_get_global_settings();
        if (!is_array($settings) || empty($settings['color']['palette'])) {
            return '';
        }

        $slug_list = is_array($slugs) ? $slugs : array($slugs);
        $slug_list = array_map('strtolower', $slug_list);

        $palettes = $settings['color']['palette'];
        if (!is_array($palettes)) {
            return '';
        }

        foreach ($palettes as $palette) {
            if (!is_array($palette)) {
                continue;
            }
            foreach ($palette as $entry) {
                if (!is_array($entry) || empty($entry['slug']) || empty($entry['color'])) {
                    continue;
                }
                if (in_array(strtolower((string) $entry['slug']), $slug_list, true)) {
                    $color = self::sanitize_color((string) $entry['color']);
                    if ($color !== '') {
                        return $color;
                    }
                }
            }
        }

        return '';
    }

    /**
     * @param string[] $keys
     */
    private static function first_theme_mod_color($keys) {
        foreach ($keys as $key) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            $raw = get_theme_mod($key, '');
            if (is_string($raw) && $raw !== '') {
                $color = self::sanitize_color($raw);
                if ($color !== '') {
                    return $color;
                }
            }
        }
        return '';
    }

    /**
     * @param mixed $color
     */
    private static function sanitize_color($color) {
        if (!is_string($color)) {
            return '';
        }
        $color = trim($color);
        if ($color === '') {
            return '';
        }
        $sanitized = sanitize_hex_color($color);
        if ($sanitized) {
            return $sanitized;
        }
        if (preg_match('/^rgba?\([^)]+\)$/i', $color)) {
            return $color;
        }
        return '';
    }
}
