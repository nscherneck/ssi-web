<?php

namespace Tests\Feature;

use App\Support\Markdown;
use App\WorkOrder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Notes, scope, diagnosis and work performed are shown as Markdown, safely.
 */
class MarkdownTest extends TestCase
{
    use DatabaseTransactions, SeedsSampleData;

    public function test_markdown_becomes_html_and_plain_line_breaks_are_kept()
    {
        $html = Markdown::toHtml("**Gate code** 1234\nAsk for Bob\n\n- one\n- two");

        $this->assertStringContainsString('<strong>Gate code</strong> 1234<br>', $html);
        $this->assertStringContainsString('<li>one</li>', $html);
        $this->assertSame('', Markdown::toHtml("  \n"));
        $this->assertSame('', Markdown::toHtml(null));
    }

    public function test_html_and_unsafe_links_are_not_run()
    {
        $html = Markdown::toHtml('<script>alert(1)</script> <img src=x onerror=alert(1)>');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        $link = Markdown::toHtml('See [click](javascript:alert(1))');
        $this->assertStringNotContainsString('javascript:', $link);
        $this->assertStringContainsString('<a>click</a>', $link);
    }

    public function test_links_open_in_a_new_tab()
    {
        $this->assertStringContainsString(
            '<a target="_blank" rel="noopener noreferrer" href="https://example.com">manual</a>',
            Markdown::toHtml('[manual](https://example.com)')
        );
    }

    public function test_plain_text_drops_the_marks()
    {
        $this->assertSame('Heading Bold & more', Markdown::toPlain("# Heading\n\n**Bold** & *more*"));
    }

    public function test_site_notes_show_as_markdown()
    {
        DB::table('sites')->where('id', $this->ids['site'])->update(['notes' => "**Key box** by the door\n<b>raw</b>"]);
        $site = \App\Site::find($this->ids['site']);

        $this->get($site->path() . '?tab=notes')->assertStatus(200)
            ->assertSee('<strong>Key box</strong> by the door', false)
            ->assertSee('&lt;b&gt;raw&lt;/b&gt;', false);
    }

    public function test_work_order_fields_show_as_markdown_and_tables_show_plain_text()
    {
        $this->post('/workorders', [
            'site_id' => $this->ids['site'], 'system_id' => $this->ids['system'], 'category' => 'Break Fix',
            'scope' => "## Trouble\n- **Panel** beeping", 'diagnosis' => '*Bad* battery', 'work_performed' => '1. Swapped it',
        ]);
        $workOrder = WorkOrder::latest('id')->first();

        $this->get($workOrder->path())->assertStatus(200)
            ->assertSee('<h2>Trouble</h2>', false)
            ->assertSee('<strong>Panel</strong> beeping', false)
            ->assertSee('<em>Bad</em> battery', false)
            ->assertSee('<li>Swapped it</li>', false);
        $this->get($workOrder->path() . '/edit')->assertSee('Markdown works here');

        $this->assertSame('Trouble Panel beeping', $workOrder->shortScope());
    }
}
