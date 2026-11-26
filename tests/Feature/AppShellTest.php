<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppShellTest extends TestCase
{
    public function test_home_page_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('app.name'));
    }

    public function test_home_page_hides_developer_links_outside_local(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('SPA playground')
            ->assertDontSee('Herozi demo pages');
    }

    public function test_local_only_routes_do_not_exist_outside_local(): void
    {
        $this->assertFalse(app()->environment('local'), 'Tests must not run with APP_ENV=local.');

        $this->get('/_dev/playground')->assertNotFound();
        $this->get('/_dev/playground/forms')->assertNotFound();
        $this->get('/_dev/herozi/index')->assertNotFound();
    }
}
