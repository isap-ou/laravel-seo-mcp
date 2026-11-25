<?php

namespace Isapp\SeoMcp\IndexNow;

/**
 * The IndexNow key of the site. The package and the SEO MCP Hub derive it from the same token, so the project sets no
 * other value: HMAC-SHA256 of the text "indexnow" with SEO_MCP_TOKEN as the key, as 64 lower case hex characters.
 * IndexNow allows 8 to 128 characters of a-z, A-Z, 0-9 and "-" (https://www.indexnow.org/documentation).
 * The key is public (the search engines read the key file), but it does not show the token: HMAC is one-way.
 * A new token gives a new key.
 */
class IndexNowKey
{
    public function for(string $token): string
    {
        return hash_hmac('sha256', 'indexnow', $token);
    }
}
