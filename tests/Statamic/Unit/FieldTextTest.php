<?php

namespace Isapp\SeoMcp\Tests\Statamic\Unit;

use Isapp\SeoMcp\Statamic\Support\FieldText;
use Isapp\SeoMcp\Tests\Statamic\StatamicTestCase;
use Statamic\Fields\Field;

class FieldTextTest extends StatamicTestCase
{
    public function test_bard_html_keeps_a_space_between_block_elements(): void
    {
        $this->assertSame('Title Para one. Next', $this->bardText('<h2>Title</h2><p>Para one.</p><p>Next</p>'));
        $this->assertSame('a b', $this->bardText('<p>a<br>b</p>'));
        $this->assertSame('Title Para', $this->bardText('<p>Title Para</p>'));
    }

    public function test_bard_prosemirror_keeps_a_space_between_block_nodes_and_at_hard_breaks(): void
    {
        $raw = [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Intro']]],
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Title']]],
            ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => 'a'],
                ['type' => 'hardBreak'],
                ['type' => 'text', 'text' => 'b'],
            ]],
        ];

        $this->assertSame('Intro Title a b', $this->bardText($raw));
    }

    public function test_bard_prosemirror_skips_sets_and_keeps_inline_marks_together(): void
    {
        $raw = [
            ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => 'Bold'],
                ['type' => 'text', 'text' => 'face', 'marks' => [['type' => 'bold']]],
            ]],
            ['type' => 'set', 'attrs' => ['id' => 's1', 'values' => ['type' => 'quote', 'text' => 'Hidden']]],
            ['type' => 'bulletList', 'content' => [
                ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'One']]]]],
                ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Two']]]]],
            ]],
        ];

        $this->assertSame('Boldface One Two', $this->bardText($raw));
    }

    public function test_an_empty_bard_value_gives_no_text(): void
    {
        $this->assertSame('', $this->bardText(null));
        $this->assertSame('', $this->bardText([]));
    }

    private function bardText(mixed $raw): string
    {
        return FieldText::of(new Field('body', ['type' => 'bard']), $raw);
    }
}
