<?php

namespace Tests\Feature;

use App\Livewire\QrCodeGenerator;
use Livewire\Livewire;
use Tests\TestCase;

class QrCodeGeneratorTest extends TestCase
{
    public function test_home_page_renders_the_generator(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeLivewire(QrCodeGenerator::class);
    }

    public function test_it_generates_an_svg_with_the_chosen_colors(): void
    {
        $component = Livewire::test(QrCodeGenerator::class)
            ->set('url', 'https://exemple.com')
            ->set('foreground', '#ff0000')
            ->set('background', '#00ff00')
            ->assertHasNoErrors();

        $svg = $component->instance()->svg;

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('#ff0000', strtolower($svg));
        $this->assertStringContainsString('#00ff00', strtolower($svg));
    }

    public function test_gradient_and_eye_color_are_rendered(): void
    {
        $svg = Livewire::test(QrCodeGenerator::class)
            ->set('useGradient', true)
            ->set('gradientEnd', '#0000ff')
            ->set('customEyes', true)
            ->set('eyeColor', '#123456')
            ->instance()->svg;

        $this->assertStringContainsString('Gradient', $svg);
        $this->assertStringContainsString('#123456', strtolower($svg));
    }

    public function test_invalid_url_shows_an_error_and_no_qr_code(): void
    {
        $component = Livewire::test(QrCodeGenerator::class)
            ->set('url', 'pas un lien')
            ->assertHasErrors(['url' => 'url']);

        $this->assertNull($component->instance()->svg);
    }

    public function test_invalid_color_is_rejected(): void
    {
        Livewire::test(QrCodeGenerator::class)
            ->set('foreground', 'rouge')
            ->assertHasErrors(['foreground']);
    }

    public function test_presets_and_swap_update_colors(): void
    {
        Livewire::test(QrCodeGenerator::class)
            ->call('applyPreset', 4)
            ->assertSet('foreground', '#fbbf24')
            ->assertSet('background', '#1e1b4b')
            ->call('swapColors')
            ->assertSet('foreground', '#1e1b4b')
            ->assertSet('background', '#fbbf24');
    }
}
