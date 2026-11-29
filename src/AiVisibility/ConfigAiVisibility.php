<?php

namespace Isapp\SeoMcp\AiVisibility;

use Illuminate\Validation\ValidationException;
use Isapp\SeoMcp\AiVisibility\Data\AiVisibilityProfile;
use Isapp\SeoMcp\Support\SiteUrl;

/**
 * Reads the AI visibility data of the site from "seo-mcp.ai_visibility": the brand, the competitors and the prompts.
 * The key of a prompt is the key of its entry. A country is turned to upper case, as in package 0.x. An unknown key is
 * an error: a typo would else drop a value without a word. Only the brand accepts "profiles" and "description".
 */
class ConfigAiVisibility
{
    /**
     * @throws ValidationException When the config is not valid. The message names the place.
     */
    public function profile(): AiVisibilityProfile
    {
        $config = config('seo-mcp.ai_visibility') ?? [];

        if (! \is_array($config)) {
            throw ValidationException::withMessages(['ai_visibility' => 'seo-mcp.ai_visibility must be an array.']);
        }

        $this->assertKeys('seo-mcp.ai_visibility', $config, ['brand', 'competitors', 'prompts']);
        $brand = $this->section('seo-mcp.ai_visibility.brand', $config['brand'] ?? null);
        $this->assertKeys('seo-mcp.ai_visibility.brand', $brand, ['names', 'domains', 'profiles', 'description']);
        $competitors = [];

        foreach ($this->section('seo-mcp.ai_visibility.competitors', $config['competitors'] ?? null) as $index => $competitor) {
            $competitor = $this->section("seo-mcp.ai_visibility.competitors.{$index}", $competitor);
            $this->assertKeys("seo-mcp.ai_visibility.competitors.{$index}", $competitor, ['names', 'domains']);
            $competitors[] = ['names' => $competitor['names'] ?? [], 'domains' => $competitor['domains'] ?? [], 'profiles' => [], 'description' => null];
        }

        $prompts = [];

        foreach ($this->section('seo-mcp.ai_visibility.prompts', $config['prompts'] ?? null) as $key => $prompt) {
            if (! \is_array($prompt)) {
                throw ValidationException::withMessages(['ai_visibility' => "seo-mcp.ai_visibility.prompts.{$key} must be an array with the key \"prompt\"."]);
            }

            $this->assertKeys("seo-mcp.ai_visibility.prompts.{$key}", $prompt, ['prompt', 'language', 'country']);
            $country = \is_string($prompt['country'] ?? null) ? strtoupper(trim($prompt['country'])) : null;
            $language = \is_string($prompt['language'] ?? null) ? trim($prompt['language']) : null;
            $prompts[] = [
                'key' => (string) $key,
                'prompt' => \is_string($prompt['prompt'] ?? null) ? trim($prompt['prompt']) : ($prompt['prompt'] ?? null),
                'language' => $language === '' ? null : $language,
                'country' => $country === '' ? null : $country,
            ];
        }

        $payload = [
            'brand' => [
                'names' => $brand['names'] ?? [],
                'domains' => $brand['domains'] ?? [],
                'profiles' => $this->profiles($brand['profiles'] ?? null),
                'description' => $this->description($brand['description'] ?? null),
            ],
            'competitors' => $competitors,
            'prompts' => $prompts,
        ];

        try {
            AiVisibilityProfile::validate($payload);
        } catch (ValidationException $e) {
            $errors = array_map(fn (array $messages): array => array_map(fn (string $message): string => "seo-mcp.ai_visibility: {$message}", $messages), $e->errors());

            throw ValidationException::withMessages($errors);
        }

        return AiVisibilityProfile::from($payload);
    }

    /**
     * The official profile URLs of the brand, trimmed. Each one is an absolute http(s) URL.
     *
     * @return array<array-key, mixed>
     *
     * @throws ValidationException When the value is not a list of absolute http(s) URLs.
     */
    private function profiles(mixed $value): array
    {
        $profiles = $this->section('seo-mcp.ai_visibility.brand.profiles', $value);

        foreach ($profiles as $index => $profile) {
            $profile = \is_string($profile) ? trim($profile) : null;

            if ($profile === null || ! SiteUrl::isAbsoluteHttp($profile)) {
                throw ValidationException::withMessages(['ai_visibility' => "seo-mcp.ai_visibility.brand.profiles.{$index} must be an absolute http(s) URL."]);
            }

            $profiles[$index] = $profile;
        }

        return $profiles;
    }

    /**
     * The brand description, trimmed. An empty description gives null.
     *
     * @throws ValidationException When the value is not null and not a string.
     */
    private function description(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! \is_string($value)) {
            throw ValidationException::withMessages(['ai_visibility' => 'seo-mcp.ai_visibility.brand.description must be a string.']);
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * A part of the config: null gives an empty array. Another value that is not an array is an error, so a typo does
     * not empty the part without a word.
     *
     * @return array<array-key, mixed>
     *
     * @throws ValidationException When the value is not null and not an array.
     */
    private function section(string $place, mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (! \is_array($value)) {
            throw ValidationException::withMessages(['ai_visibility' => "{$place} must be an array."]);
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $allowed
     *
     * @throws ValidationException When $values has a key that is not allowed.
     */
    private function assertKeys(string $place, array $values, array $allowed): void
    {
        $unknown = array_diff(array_map('strval', array_keys($values)), $allowed);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['ai_visibility' => "{$place}: the key \"".implode('", "', $unknown).'" is unknown.']);
        }
    }
}
