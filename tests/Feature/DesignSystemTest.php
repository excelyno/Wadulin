<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    public function test_icon_component_renders_decorative_svg(): void
    {
        $this->blade('<x-icon name="bell" class="size-5" />')
            ->assertSee('<svg', false)
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('class="shrink-0 size-5"', false);
    }

    public function test_unknown_icon_name_fails_loudly(): void
    {
        $this->expectExceptionMessage('Ikon [nope] tidak dikenal.');

        $this->blade('<x-icon name="nope" />');
    }
}
