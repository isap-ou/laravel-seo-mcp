<?php

namespace Isapp\SeoMcp\Statamic\Support;

use Illuminate\Support\Arr;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Grid;
use Statamic\Fieldtypes\Group;
use Statamic\Fieldtypes\Lists;
use Statamic\Fieldtypes\Markdown;
use Statamic\Fieldtypes\Replicator;
use Statamic\Fieldtypes\Text;
use Statamic\Fieldtypes\Textarea;

/**
 * Gives the plain text of a raw Statamic field value.
 *
 * The fieldtype class decides the text, not the field handle. A subclass of a fieldtype gets the same text.
 * The text comes from the raw value. This class never augments a value.
 * A line break joins the parts of a value with more than one part.
 */
final class FieldText
{
    /**
     * The HTML tags that start or end a block of text, and the line break tag.
     */
    private const HTML_BLOCK_TAGS = 'address|article|aside|blockquote|br|dd|details|div|dl|dt|figcaption|figure|footer|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|summary|table|tbody|td|tfoot|th|thead|tr|ul';

    /**
     * Get the plain text of a raw field value.
     *
     * A fieldtype without text gives "".
     */
    public static function of(Field $field, mixed $raw): string
    {
        $fieldtype = $field->fieldtype();

        // Bard extends Replicator, so Bard comes first.
        if ($fieldtype instanceof Bard) {
            return self::bard($raw);
        }

        if ($fieldtype instanceof Replicator) {
            return self::join(array_map(
                fn ($set) => is_array($set)
                    ? self::ofSet($fieldtype, $set['type'] ?? null, array_diff_key($set, array_flip(['id', 'type', 'enabled'])))
                    : '',
                self::rows($raw),
            ));
        }

        if ($fieldtype instanceof Grid) {
            return self::join(array_map(
                fn ($row) => self::ofFields($fieldtype->fields(), $row),
                self::rows($raw),
            ));
        }

        if ($fieldtype instanceof Group) {
            return self::ofFields($fieldtype->fields(), $raw);
        }

        if ($fieldtype instanceof Lists) {
            return self::join(array_map(fn ($item) => self::scalar($item), self::rows($raw)));
        }

        if ($fieldtype instanceof Markdown) {
            return strip_tags(self::scalar($raw));
        }

        if ($fieldtype instanceof Text || $fieldtype instanceof Textarea) {
            return self::scalar($raw);
        }

        return '';
    }

    /**
     * Get the text of the nested fields, in field order.
     */
    public static function ofFields(Fields $fields, mixed $values): string
    {
        $values = is_array($values) ? $values : [];

        return self::join($fields->all()->map(
            fn (Field $field, $handle) => self::of($field, $values[$handle] ?? null)
        )->all());
    }

    /**
     * Get the text of all strings in a raw value, in data order.
     *
     * A set that is not in the blueprint gets its text this way.
     */
    public static function ofStrings(mixed $raw): string
    {
        if (is_array($raw)) {
            return self::join(array_map(fn ($value) => self::ofStrings($value), array_values($raw)));
        }

        return is_string($raw) ? $raw : '';
    }

    /**
     * Get the text of one Replicator or Bard set.
     *
     * The values are the set data without the set id, type and enabled keys.
     * A set type that is not in the blueprint gets the text of its raw strings.
     *
     * @param  array<string, mixed>  $values
     */
    public static function ofSet(Replicator $fieldtype, mixed $type, array $values): string
    {
        if (! is_string($type) || ! $fieldtype->flattenedSetsConfig()->has($type)) {
            return self::ofStrings($values);
        }

        return self::ofFields($fieldtype->fields($type), $values);
    }

    /**
     * Get the plain text of a Bard value without its sets.
     *
     * Statamic bardText() glues words at heading, hard break and HTML element edges.
     * This method puts a space at each block edge and each line break, then collapses the whitespace.
     */
    private static function bard(mixed $raw): string
    {
        if (is_string($raw)) {
            // A Bard field with save_html keeps an HTML string.
            $text = strip_tags((string) preg_replace('/<\/?(?:'.self::HTML_BLOCK_TAGS.')\b[^>]*>/i', ' $0 ', $raw));
        } elseif (is_array($raw)) {
            $text = self::proseMirror(Arr::isAssoc($raw) ? [$raw] : $raw);
        } else {
            return '';
        }

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Get the text of ProseMirror nodes.
     *
     * A text node gives its text. Marks are on text nodes, so inline words stay together.
     * A hard break gives a space. A set gives no text.
     * Each other node with content is a block node. A space goes before and after its text.
     *
     * @param  array<array-key, mixed>  $nodes
     */
    private static function proseMirror(array $nodes): string
    {
        $text = '';

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $type = $node['type'] ?? null;

            if ($type === 'text') {
                $text .= self::scalar($node['text'] ?? '');
            } elseif ($type === 'hardBreak') {
                $text .= ' ';
            } elseif ($type !== 'set' && is_array($node['content'] ?? null)) {
                $text .= ' '.self::proseMirror($node['content']).' ';
            }
        }

        return $text;
    }

    /**
     * Get the rows of a list value. A value that is not an array has no rows.
     *
     * @return list<mixed>
     */
    private static function rows(mixed $raw): array
    {
        return is_array($raw) ? array_values($raw) : [];
    }

    /**
     * Get a scalar value as a string. Other values give "".
     */
    private static function scalar(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }

    /**
     * Join the parts that are not empty with a line break.
     *
     * @param  array<array-key, string>  $parts
     */
    private static function join(array $parts): string
    {
        return implode("\n", array_filter($parts, fn (string $part) => $part !== ''));
    }
}
