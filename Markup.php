<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPlandalfBundle;

final class Markup
{
    public const MODES = ['live' => 'Live', 'test' => 'Test'];
    public const OPEN = [
        'modal' => 'Centred box', 'slideout' => 'Panel from the side',
        'bottom' => 'Sheet from the bottom', 'fullscreen' => 'Full screen',
    ];
    public const SHOW = [
        'inline' => 'In the page', 'bar' => 'Floating bar', 'banner' => 'Strip at the top of the page',
    ];
    public const SIZE = [
        'standard' => 'Standard', 'compact' => 'Compact', 'wide' => 'Wide', 'fullscreen' => 'Full screen',
    ];
    public const ALIGN = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public static function host(?string $host): bool
    {
        return strlen($host ?? '') <= 253 && str_ends_with(strtolower($host ?? ''), '.plandalf.dev')
            && false !== filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }

    private static function _slug(string $input): string
    {
        return preg_match('/^[a-zA-Z0-9_-]+$/D', $input) ? $input : '';
    }

    public static function render(string $kind, array $args, ?string $default = null): string
    {
        $args = array_filter($args, 'is_string');
        $mode = $args['mode'] ?? '';
        $mode = isset(self::MODES[$mode]) ? $mode : ('test' === $default ? 'test' : 'live');
        $link = trim($args['link'] ?? '');
        if (preg_match('~^https?://~i', $link)) {
            $link = filter_var($link, FILTER_VALIDATE_URL) && null === parse_url($link, PHP_URL_USER) ? basename((string) parse_url($link, PHP_URL_PATH)) : '';
        }
        $slug = self::_slug($link);
        $timer = self::_slug(trim($args['timer'] ?? ''));
        $frame = $args['frame'] ?? '';
        if ('timer' === $kind) {
            $frame = isset(self::SHOW[$frame]) ? $frame : 'inline';

            return '' !== $timer ? "<div data-plandalf-promo=\"$timer\" data-plandalf-frame=\"$frame\"></div>" : '';
        }
        if ('' === $slug || ('checkout' === $kind && '' === $timer && ($args['timer'] ?? '') !== '')) {
            return '';
        }
        if ('embed' === $kind) {
            return "<div style=\"isolation: isolate; width: 100%; margin:1em 0\" data-plandalf-mount=\"$slug\""
                ." data-plandalf-mode=\"$mode\"></div>";
        }
        $frame = isset(self::OPEN[$frame]) ? $frame : 'modal';
        $size = $args['size'] ?? '';
        $size = isset(self::SIZE[$size]) ? $size : 'standard';
        $align = $args['align'] ?? '';
        $align = isset(self::ALIGN[$align]) ? $align : 'left';
        $class = htmlspecialchars(trim($args['css'] ?? 'plandalf-button'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars(trim($args['label'] ?? '') ?: 'Buy now', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<div style=\"margin:1em 0; text-align: $align\"><button type=\"button\""
            .('' !== $class ? " class=\"$class\"" : '')
            .' style="float:none;width:auto;height:auto;line-height:1.4;background:#12645d;color:white;padding:.7em 1.3em;border:0;'
            .'border-radius:4px;cursor:pointer"'
            ." data-plandalf-present=\"$slug\" data-plandalf-mode=\"$mode\" data-plandalf-frame=\"$frame\""
            ." data-plandalf-size=\"$size\"".('' !== $timer ? " data-plandalf-apply-promo=\"$timer\"" : '')
            .">$label</button></div>";
    }
}
