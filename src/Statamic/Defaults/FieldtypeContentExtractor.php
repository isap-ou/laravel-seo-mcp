<?php

namespace Isapp\SeoMcp\Statamic\Defaults;

use Illuminate\Support\Arr;
use Isapp\SeoMcp\Content\Data\Block;
use Isapp\SeoMcp\Content\Data\BlockRole;
use Isapp\SeoMcp\Content\Data\MediaItem;
use Isapp\SeoMcp\Content\Data\Taxonomy;
use Isapp\SeoMcp\Statamic\Contracts\EntryContentExtractor;
use Isapp\SeoMcp\Statamic\Contracts\EntryLocaleResolver;
use Isapp\SeoMcp\Statamic\Support\FieldText;
use Statamic\Contracts\Assets\AssetContainer as AssetContainerContract;
use Statamic\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Site;
use Statamic\Facades\Term;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fieldtypes\Assets\Assets;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Grid;
use Statamic\Fieldtypes\Group;
use Statamic\Fieldtypes\Lists;
use Statamic\Fieldtypes\Markdown;
use Statamic\Fieldtypes\Replicator;
use Statamic\Fieldtypes\Slug;
use Statamic\Fieldtypes\Terms;
use Statamic\Fieldtypes\Text;
use Statamic\Fieldtypes\Textarea;
use Statamic\Taxonomies\LocalizedTerm;
use Statamic\Taxonomies\Term as StatamicTerm;

/**
 * The default EntryContentExtractor.
 *
 * It reads the blueprint fields of an entry in order, one level deep.
 * The fieldtype class decides the output, not the field handle.
 * It reads raw values and never augments them. It never falls back to another locale.
 *
 * A project can extend this class and override one method.
 */
class FieldtypeContentExtractor implements EntryContentExtractor
{
    /**
     * The default has no summary. It does not guess a summary field.
     */
    public function summary(Entry $entry): string
    {
        return '';
    }

    public function blocks(Entry $entry): array
    {
        $parts = [];

        foreach ($this->fields($entry) as $field) {
            if ($this->isSkipped($field)) {
                continue;
            }

            $fieldtype = $field->fieldtype();
            $raw = $this->raw($entry, $field);

            if ($fieldtype instanceof Bard) {
                array_push($parts, ...$this->bardParts($field, $fieldtype, $raw));
            } elseif ($fieldtype instanceof Replicator) {
                array_push($parts, ...$this->replicatorParts($field, $fieldtype, $raw));
            } elseif ($this->hasText($field)) {
                $parts[] = $this->fieldPart($field, $raw);
            }
        }

        $blocks = [];

        foreach ($parts as $position => $part) {
            $blocks[] = new Block(
                key: $part['key'],
                position: $position,
                type: $part['type'],
                role: BlockRole::forType($part['type']),
                visible: $part['visible'],
                heading: null,
                text: $part['text'],
                items: null,
                fields: $part['fields'],
                media: $part['media'],
            );
        }

        return $blocks;
    }

    /**
     * Get one Taxonomy for each taxonomy of each top-level terms field.
     *
     * The term titles are in the page locale, with no fallback. A term with no local title gives "".
     */
    public function taxonomies(Entry $entry): array
    {
        $taxonomies = [];

        foreach ($this->fields($entry) as $field) {
            $fieldtype = $field->fieldtype();

            if (! $fieldtype instanceof Terms) {
                continue;
            }

            $ids = Arr::wrap($this->raw($entry, $field));
            $handles = $fieldtype->taxonomies();
            $site = $this->termSite($entry);

            foreach ($handles as $handle) {
                $titles = [];

                foreach ($ids as $id) {
                    $id = (string) $id;
                    $id = str_contains($id, '::') ? $id : $handles[0].'::'.$id;

                    if (! str_starts_with($id, $handle.'::')) {
                        continue;
                    }

                    // The Term contract has no methods. Both Statamic term classes have in().
                    $term = Term::find($id);

                    if (! $term instanceof LocalizedTerm && ! $term instanceof StatamicTerm) {
                        continue;
                    }

                    // LocalizedTerm::get() reads the data of one locale only. title() and value() fall back.
                    $titles[] = (string) $term->in($site)->get('title', '');
                }

                $taxonomies[] = new Taxonomy($handle, $titles);
            }
        }

        return $taxonomies;
    }

    /**
     * Get the handle of the Statamic site that gives the term titles.
     *
     * The site language must be the locale that the EntryLocaleResolver gives for the entry.
     * The entry site wins when its language matches. Otherwise the first site with that language wins.
     * When no site has that language, the result is the entry site.
     */
    protected function termSite(Entry $entry): string
    {
        $locale = app(EntryLocaleResolver::class)->locale($entry);

        if ($entry->site()->lang() === $locale) {
            return $entry->locale();
        }

        foreach (Site::all() as $site) {
            if ($site->lang() === $locale) {
                return $site->handle();
            }
        }

        return $entry->locale();
    }

    /**
     * Get the raw values of the top-level fields without text.
     *
     * The title, slug and terms fields are not in the result.
     */
    public function extra(Entry $entry): array
    {
        $extra = [];

        foreach ($this->fields($entry) as $handle => $field) {
            if ($this->isSkipped($field) || $this->hasText($field)) {
                continue;
            }

            $extra[$handle] = $this->raw($entry, $field);
        }

        return $extra;
    }

    /**
     * Get the raw value of a top-level field, with no locale fallback.
     *
     * The entry keeps the value of a localizable field. The origin keeps the value of a field that is not localizable.
     */
    protected function raw(Entry $entry, Field $field): mixed
    {
        $handle = $field->handle();

        return $field->isLocalizable() ? $entry->get($handle) : $entry->value($handle);
    }

    /**
     * Get the top-level blueprint fields of the entry in order, keyed by handle.
     *
     * @return iterable<string, Field>
     */
    protected function fields(Entry $entry): iterable
    {
        return $entry->blueprint()->fields()->all();
    }

    /**
     * Check that the field is a title, slug or terms field. These fields are not blocks and not extra.
     */
    protected function isSkipped(Field $field): bool
    {
        $fieldtype = $field->fieldtype();

        return in_array($field->handle(), ['title', 'slug'], true)
            || $fieldtype instanceof Slug
            || $fieldtype instanceof Terms;
    }

    /**
     * Check that the fieldtype gives text.
     */
    protected function hasText(Field $field): bool
    {
        $fieldtype = $field->fieldtype();

        foreach ([Text::class, Textarea::class, Markdown::class, Bard::class, Replicator::class, Grid::class, Group::class, Lists::class] as $class) {
            if ($fieldtype instanceof $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the parts of a field block.
     *
     * @return array{key: string, type: string, visible: bool, text: string, fields: array<string, mixed>, media: list<MediaItem>}
     */
    protected function fieldPart(Field $field, mixed $raw): array
    {
        $fieldtype = $field->fieldtype();

        return [
            'key' => $field->handle(),
            'type' => $field->handle(),
            'visible' => true,
            'text' => FieldText::of($field, $raw),
            'fields' => [$field->handle() => $raw],
            'media' => $fieldtype instanceof Group && is_array($raw) ? $this->media($fieldtype->fields(), $raw) : [],
        ];
    }

    /**
     * Get one block part for each Replicator set.
     *
     * @return list<array{key: string, type: string, visible: bool, text: string, fields: array<string, mixed>, media: list<MediaItem>}>
     */
    protected function replicatorParts(Field $field, Replicator $fieldtype, mixed $raw): array
    {
        $parts = [];

        foreach (is_array($raw) ? array_values($raw) : [] as $index => $set) {
            if (! is_array($set)) {
                continue;
            }

            $parts[] = $this->setPart(
                $fieldtype,
                (string) ($set['id'] ?? $field->handle().'.'.$index),
                (string) ($set['type'] ?? ''),
                (bool) ($set['enabled'] ?? true),
                array_diff_key($set, array_flip(['id', 'type', 'enabled'])),
            );
        }

        return $parts;
    }

    /**
     * Get the block parts of a Bard field in document order.
     *
     * The prose becomes one block with the field handle as type. It takes the place of the first prose node.
     * A value without prose gives a prose block with "" text before the sets.
     * Each set becomes one block with the set handle as type.
     *
     * @return list<array{key: string, type: string, visible: bool, text: string, fields: array<string, mixed>, media: list<MediaItem>}>
     */
    protected function bardParts(Field $field, Bard $fieldtype, mixed $raw): array
    {
        $nodes = is_array($raw) ? (Arr::isAssoc($raw) ? [$raw] : $raw) : [];
        $prose = [];
        $parts = [];
        $proseAt = null;

        foreach ($nodes as $index => $node) {
            if (is_array($node) && ($node['type'] ?? null) === 'set') {
                $values = $node['attrs']['values'] ?? [];
                $values = is_array($values) ? $values : [];

                $parts[] = $this->setPart(
                    $fieldtype,
                    (string) ($node['attrs']['id'] ?? $field->handle().'.'.$index),
                    (string) ($values['type'] ?? ''),
                    (bool) ($node['attrs']['enabled'] ?? true),
                    array_diff_key($values, array_flip(['type', 'enabled'])),
                );

                continue;
            }

            $prose[] = $node;
            $proseAt ??= count($parts);
        }

        // A Bard field with save_html keeps an HTML string.
        $value = is_string($raw) ? $raw : $prose;

        array_splice($parts, $proseAt ?? 0, 0, [[
            'key' => $field->handle(),
            'type' => $field->handle(),
            'visible' => true,
            'text' => FieldText::of($field, $value),
            'fields' => [$field->handle() => $value],
            'media' => [],
        ]]);

        return $parts;
    }

    /**
     * Get the parts of a set block.
     *
     * @param  array<string, mixed>  $values  The set data without the id, type and enabled keys.
     * @return array{key: string, type: string, visible: bool, text: string, fields: array<string, mixed>, media: list<MediaItem>}
     */
    protected function setPart(Replicator $fieldtype, string $key, string $type, bool $visible, array $values): array
    {
        $known = $fieldtype->flattenedSetsConfig()->has($type);

        return [
            'key' => $key,
            'type' => $type,
            'visible' => $visible,
            'text' => FieldText::ofSet($fieldtype, $type, $values),
            'fields' => $values,
            'media' => $known ? $this->media($fieldtype->fields($type), $values) : [],
        ];
    }

    /**
     * Get the URL and alt text of each asset in the assets fields of a set or group.
     *
     * An asset that does not exist or has no URL is not in the result.
     *
     * @param  array<string, mixed>  $values
     * @return list<MediaItem>
     */
    protected function media(Fields $fields, array $values): array
    {
        $media = [];

        foreach ($fields->all() as $handle => $field) {
            if (! $field->fieldtype() instanceof Assets || ! $container = $this->assetContainer($field)) {
                continue;
            }

            foreach (Arr::wrap($values[$handle] ?? null) as $path) {
                $asset = is_string($path) ? $container->asset($path) : null;
                $url = $asset?->url();

                if ($url === null) {
                    continue;
                }

                $media[] = new MediaItem($url, (string) $asset->get('alt', ''));
            }
        }

        return $media;
    }

    /**
     * Get the asset container of an assets field.
     *
     * The field config names the container. Without that config, the only container is used.
     * This follows Statamic\Fieldtypes\Assets\Assets::container(), but it gives null in place of an exception.
     */
    protected function assetContainer(Field $field): ?AssetContainerContract
    {
        if ($handle = $field->get('container')) {
            return AssetContainer::find($handle);
        }

        $containers = AssetContainer::all();

        return $containers->count() === 1 ? $containers->first() : null;
    }
}
