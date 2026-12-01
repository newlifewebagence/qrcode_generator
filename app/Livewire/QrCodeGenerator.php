<?php

namespace App\Livewire;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\EyeFill;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\Gradient;
use BaconQrCode\Renderer\RendererStyle\GradientType;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Livewire\Attributes\Computed;
use Livewire\Component;

class QrCodeGenerator extends Component
{
    public string $url = 'https://laravel.com';

    public string $foreground = '#111827';

    public string $background = '#ffffff';

    public bool $useGradient = false;

    public string $gradientEnd = '#7c3aed';

    public string $gradientType = 'diagonal';

    public bool $customEyes = false;

    public string $eyeColor = '#e11d48';

    public int $size = 300;

    public int $margin = 2;

    /** Préréglages de couleurs proposés à l'utilisateur. */
    public array $presets = [
        ['name' => 'Classique', 'fg' => '#111827', 'bg' => '#ffffff'],
        ['name' => 'Océan', 'fg' => '#0e7490', 'bg' => '#ecfeff'],
        ['name' => 'Forêt', 'fg' => '#166534', 'bg' => '#f0fdf4'],
        ['name' => 'Corail', 'fg' => '#be123c', 'bg' => '#fff1f2'],
        ['name' => 'Nuit', 'fg' => '#fbbf24', 'bg' => '#1e1b4b'],
    ];

    protected function rules(): array
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'url' => ['required', 'url', 'max:2000'],
            'foreground' => $hex,
            'background' => $hex,
            'gradientEnd' => $hex,
            'eyeColor' => $hex,
            'gradientType' => ['required', 'in:vertical,horizontal,diagonal,radial'],
            'size' => ['required', 'integer', 'min:100', 'max:1000'],
            'margin' => ['required', 'integer', 'min:0', 'max:10'],
        ];
    }

    protected function messages(): array
    {
        return [
            'url.required' => 'Veuillez saisir un lien.',
            'url.url' => 'Le lien doit être une URL valide (ex : https://exemple.com).',
            'url.max' => 'Le lien est trop long.',
            '*.regex' => 'Couleur invalide (format attendu : #RRGGBB).',
        ];
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property);
    }

    public function applyPreset(int $index): void
    {
        if (! isset($this->presets[$index])) {
            return;
        }

        $this->foreground = $this->presets[$index]['fg'];
        $this->background = $this->presets[$index]['bg'];
        $this->useGradient = false;
        $this->customEyes = false;
    }

    public function swapColors(): void
    {
        [$this->foreground, $this->background] = [$this->background, $this->foreground];
    }

    /**
     * Génère le QR code au format SVG, ou null si les paramètres sont invalides.
     */
    #[Computed]
    public function svg(): ?string
    {
        if ($this->getErrorBag()->isNotEmpty() || $this->validator()->fails()) {
            return null;
        }

        $background = $this->toRgb($this->background);
        $eyes = $this->customEyes
            ? EyeFill::uniform($this->toRgb($this->eyeColor))
            : EyeFill::inherit();

        $fill = $this->useGradient
            ? Fill::withForegroundGradient(
                $background,
                new Gradient($this->toRgb($this->foreground), $this->toRgb($this->gradientEnd), $this->gradientTypeEnum()),
                $eyes, $eyes, $eyes
            )
            : Fill::withForegroundColor($background, $this->toRgb($this->foreground), $eyes, $eyes, $eyes);

        $renderer = new ImageRenderer(
            new RendererStyle($this->size, $this->margin, null, null, $fill),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($this->url);
    }

    /**
     * Contraste approximatif entre le premier plan et le fond (ratio WCAG).
     * Un ratio trop faible rend le QR code difficile à scanner.
     */
    #[Computed]
    public function contrast(): ?float
    {
        if (! $this->isHex($this->foreground) || ! $this->isHex($this->background)) {
            return null;
        }

        $l1 = $this->luminance($this->foreground);
        $l2 = $this->luminance($this->background);

        return round((max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05), 1);
    }

    public function render()
    {
        return view('livewire.qr-code-generator');
    }

    private function validator(): \Illuminate\Validation\Validator
    {
        return validator($this->all(), $this->rules(), $this->messages());
    }

    private function gradientTypeEnum(): GradientType
    {
        return match ($this->gradientType) {
            'vertical' => GradientType::VERTICAL(),
            'horizontal' => GradientType::HORIZONTAL(),
            'radial' => GradientType::RADIAL(),
            default => GradientType::DIAGONAL(),
        };
    }

    private function isHex(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $value);
    }

    private function toRgb(string $hex): Rgb
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return new Rgb($r, $g, $b);
    }

    private function luminance(string $hex): float
    {
        $channels = array_map(function (int $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, sscanf($hex, '#%02x%02x%02x'));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
