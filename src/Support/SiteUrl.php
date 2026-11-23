<?php

namespace Isapp\SeoMcp\Support;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

/**
 * The URLs of this site: the scheme, host and port of "app.url".
 * The tools that fetch or render a URL accept only these URLs.
 */
class SiteUrl
{
    private const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * Rebuild the URL as "scheme://host[:port]path[?query]" when it is on this site. Else return null.
     *
     * The URL must have the scheme, host and port of "app.url". Scheme and host compare without case.
     * A missing port is the default port of the scheme (http: 80, https: 443).
     * These URLs are not on this site: a URL without a scheme ("//host/path" or "host/path"), a URL with
     * a user or password, and a URL with "\", whitespace or a control character. Other URL parsers
     * (for example a browser) can read the host of such a URL in a different way from parse_url().
     * The caller uses the rebuilt URL, not the input. Thus it cannot read a different host.
     */
    public static function normalize(string $url): ?string
    {
        // preg_match() returns false for invalid UTF-8. That also rejects the URL.
        if (preg_match('/[\\\\\s\p{Z}\p{Cc}]/u', $url) !== 0) {
            return null;
        }

        $site = parse_url((string) config('app.url'));
        $parts = parse_url($url);

        if (! \is_array($site) || ! \is_array($parts)
            || ! isset($site['scheme'], $site['host'], $parts['scheme'], $parts['host'])
            || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $defaultPort = self::DEFAULT_PORTS[$scheme] ?? null;
        $port = $parts['port'] ?? $defaultPort;
        $sitePort = $site['port'] ?? self::DEFAULT_PORTS[strtolower($site['scheme'])] ?? null;

        if ($scheme !== strtolower($site['scheme']) || $host !== strtolower($site['host']) || $port !== $sitePort) {
            return null;
        }

        $path = $parts['path'] ?? '';

        return "{$scheme}://{$host}"
            .($port === $defaultPort ? '' : ":{$port}")
            .($path === '' ? '/' : $path)
            .(isset($parts['query']) ? "?{$parts['query']}" : '');
    }

    /**
     * Check that a URL is absolute with the scheme http or https and a host. Any host passes, also a host with letters
     * that are not ASCII. A URL with whitespace or a control character does not pass.
     */
    public static function isAbsoluteHttp(string $url): bool
    {
        if (preg_match('/[\s\p{Cc}]/u', $url) !== 0) {
            return false;
        }

        $parts = parse_url($url);

        return \is_array($parts)
            && \in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && ($parts['host'] ?? '') !== '';
    }

    /**
     * The origin of this site, "scheme://host[:port]", without a slash at the end. Null when "app.url" has no scheme or host.
     */
    public static function origin(): ?string
    {
        $home = self::normalize((string) config('app.url'));

        if ($home === null) {
            return null;
        }

        $parts = parse_url($home);

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Resolve a reference (a path or a URL) against a base URL. Null when the base or the reference is malformed.
     * The result can be on another host. Call normalize() to keep only the URLs of this site.
     */
    public static function absolute(string $base, string $reference): ?string
    {
        try {
            return (string) UriResolver::resolve(new Uri($base), new Uri(trim($reference)));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The path and the query of a URL, for example "/en/services?page=2". The path is "/" when the URL has none.
     */
    public static function pathAndQuery(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return ($path === '' ? '/' : $path).(\is_string($query) && $query !== '' ? "?{$query}" : '');
    }
}
