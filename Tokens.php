<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPlandalfBundle;

final class Tokens
{
    private const TOKEN = '~\{plandalf:(buy|checkout|timer)(?:\|([^{}<>]*))?\}~';

    // A token alone in a paragraph, div or span. Comments, code and form text are
    // skipped. Mautic's token picker leaves a non-breaking space after the token.
    private const PLACE = '~(?:<!--.*?-->|<(script|style|textarea|template|title|pre)\b.*?</\1\s*>)(*SKIP)(*F)'
        .'|<(?<tag>p|div|span)\b[^>]*>(?<space>(?:\s|&nbsp;|&\#160;|\x{A0}|<br\s*/?>)*)'
        .'\{plandalf:(?<kind>buy|checkout|timer)(?:\|(?<args>[^{}<>]*))?\}(?&space)</\g{tag}\s*>~isu';

    public static function email(string $text): string
    {
        return preg_replace(self::TOKEN, '', $text);
    }

    // Only the unmodified saved body may supply tokens. Leave the live head,
    // tracking code, visitor substitutions and surrounding markup untouched.
    public static function page(string $saved, string $page, string $host, string $mode, bool $every): string
    {
        if (!Markup::host($host)) {
            return $page;
        }
        $used = false;
        if (str_contains($saved, '{plandalf:') && preg_match('~<body\b[^>]*>(.*)</body\s*>~is', $saved, $match)) {
            $body = $match[1];
            if ('' !== $body && 1 === substr_count($page, $body)) {
                $changed = preg_replace_callback(self::PLACE, static function (array $match) use ($mode, &$used): string {
                    $args = [];
                    foreach (explode('|', html_entity_decode($match['args'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')) as $field) {
                        [$name, $value] = array_pad(explode('=', trim($field), 2), 2, '');
                        $args[$name] = $value;
                    }
                    $kind = ['buy'=>'checkout', 'checkout'=>'embed', 'timer'=>'timer'][$match['kind']];
                    $html = Markup::render($kind, $args, $mode);
                    $used = $used || '' !== $html;

                    return $html;
                }, $body);
                if (is_string($changed) && $changed !== $body) {
                    $page = str_replace($body, $changed, $page);
                }
            }
        }
        if (($used || $every) && !str_contains($page, '/js/plandalf-sdk.js')) {
            $scripts = '<script>'.file_get_contents(__DIR__.'/Assets/guard.js').'</script><script async src="https://'.$host.'/js/plandalf-sdk.js"></script>';
            $end = strripos($page, '</body>');
            $page = false === $end ? $page.$scripts : substr_replace($page, $scripts, $end, 0);
        }

        return $page;
    }
}
