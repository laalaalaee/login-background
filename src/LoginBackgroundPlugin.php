<?php

namespace Laalaalaee\LoginBackground;

use App\Contracts\Plugins\HasPluginSettings;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Custom background image for the login page.
 *
 * Changed in Admin > Plugins > Login Background > Settings (admins only).
 * Settings are saved in storage/app/login-background.json and the image in
 * storage/app/public/login-background/, so panel updates keep them.
 * Styles only apply to the login/auth layout (.fi-simple-layout).
 */
class LoginBackgroundPlugin implements HasPluginSettings, Plugin
{
    private const DIRECTORY = 'login-background';

    private const DEFAULTS = [
        'background' => null,
        'overlay' => 55,
        'glass' => true,
        'blur' => 18,
    ];

    /** Images bigger than this (in pixels) are kept as they are, so decoding them can't run PHP out of memory. */
    private const MAX_PIXELS = 50_000_000;

    public function getId(): string
    {
        return 'login-background';
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString($this->styles()));
    }

    public function boot(Panel $panel): void {}

    public function getSettingsFormData(): array
    {
        return $this->settings();
    }

    public function getSettingsForm(): array
    {
        return [
            Section::make('Background')
                ->columns()
                ->schema([
                    FileUpload::make('background')
                        ->label('Background image')
                        ->helperText('Any JPG, PNG or WebP. It is shrunk in your browser before it uploads, so even huge wallpapers work on servers with small upload limits.')
                        ->image()
                        ->disk('public')
                        ->directory(self::DIRECTORY)
                        ->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        // Shrink in the browser first (fits inside 1920×1920, never upscaled), so the
                        // upload stays small even where nginx/PHP only accept 1–2 MB.
                        ->automaticallyResizeImagesMode('contain')
                        ->automaticallyResizeImagesToWidth('1920')
                        ->automaticallyResizeImagesToHeight('1920')
                        ->automaticallyUpscaleImagesWhenResizing(false)
                        ->extraAlpineAttributes([
                            // Filament has no option for the output format, so set it on FilePond once it exists:
                            // JPEG at quality 85 keeps a Full HD photo around 200–500 KB.
                            'x-init' => "const lbWait = setInterval(() => { if (! \$data.pond) return; clearInterval(lbWait); \$data.pond.setOptions({ imageTransformOutputMimeType: 'image/jpeg', imageTransformOutputQuality: 85 }) }, 50)",
                        ])
                        ->columnSpanFull(),
                    TextInput::make('overlay')
                        ->label('Darken background')
                        ->helperText('0 = none, 90 = very dark.')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(90)
                        ->suffix('%')
                        ->required(),
                ]),
            Section::make('Login card')
                ->columns()
                ->schema([
                    Toggle::make('glass')
                        ->label('Glass card')
                        ->helperText('See-through card so the form stays readable on top of the image.')
                        ->live(),
                    TextInput::make('blur')
                        ->label('Glass blur')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(40)
                        ->suffix('px')
                        ->required()
                        ->visible(fn ($get) => (bool) $get('glass')),
                ]),
        ];
    }

    public function saveSettings(array $data): void
    {
        $old = $this->settings();
        $new = array_merge($old, array_intersect_key($data, self::DEFAULTS));

        if (is_array($new['background'])) {
            $new['background'] = array_values($new['background'])[0] ?? null;
        }
        $new['background'] = $new['background'] ?: null;

        if ($new['background'] && $new['background'] !== $old['background']) {
            $new['background'] = $this->shrink($new['background']);
        }
        if ($old['background'] && $old['background'] !== $new['background']) {
            Storage::disk('public')->delete($old['background']);
        }

        File::put($this->settingsFile(), json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        Notification::make()
            ->title('Login background saved')
            ->body('Open the login page in a private window to see it.')
            ->success()
            ->send();
    }

    private function styles(): string
    {
        $s = $this->settings();
        if (!$s['background'] || !Storage::disk('public')->exists($s['background'])) {
            return '';
        }

        $dark = $this->clamp($s['overlay'], 0, 90) / 100;
        $css = sprintf(
            '.fi-simple-layout{background:radial-gradient(ellipse at center,rgba(0,0,0,%.2F) 0%%,rgba(0,0,0,%.2F) 100%%),url("%s") center/cover no-repeat #0b0b0f;}',
            $dark * 0.1,
            $dark,
            '/storage/' . $this->safePath($s['background']),
        );

        // Keep the footer text readable on top of the image.
        $css .= 'body:has(.fi-simple-layout) footer{color:rgba(255,255,255,.75) !important;text-shadow:0 1px 3px rgba(0,0,0,.6);}';

        if ($s['glass']) {
            $css .= sprintf(':root{--lb-blur:%dpx;}', (int) $this->clamp($s['blur'], 0, 40));
            $css .= $this->read(dirname(__DIR__) . '/resources/glass.css');
        }

        return '<style>' . $css . '</style>';
    }

    /** @return array<string, mixed> */
    private function settings(): array
    {
        $file = $this->settingsFile();
        $saved = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return array_merge(self::DEFAULTS, is_array($saved) ? array_intersect_key($saved, self::DEFAULTS) : []);
    }

    private function settingsFile(): string
    {
        return storage_path('app/login-background.json');
    }

    /** Shrink to Full HD WebP. Keeps the original if GD is missing or anything goes wrong. */
    private function shrink(string $path): string
    {
        try {
            $disk = Storage::disk('public');
            if (!function_exists('imagewebp') || !$disk->exists($path)) {
                return $path;
            }

            $bytes = (string) $disk->get($path);
            $info = @getimagesizefromstring($bytes);
            if (!$info || $info[0] * $info[1] > self::MAX_PIXELS) {
                return $path;
            }

            @ini_set('memory_limit', '512M');
            $src = @imagecreatefromstring($bytes);
            if ($src === false) {
                return $path;
            }
            $src = $this->uprightPhoto($src, $bytes);

            // Shrink until it just covers a 1920×1080 screen. Never upscale, never crop
            // (the browser crops with background-size: cover, so portrait photos still work on phones).
            [$w, $h] = [imagesx($src), imagesy($src)];
            $scale = min(1, max(1920 / $w, 1080 / $h));
            if ($scale >= 1 && str_ends_with(strtolower($path), '.webp')) {
                return $path; // already small enough
            }

            $tw = max(1, (int) round($w * $scale));
            $th = max(1, (int) round($h * $scale));
            $out = imagecreatetruecolor($tw, $th);
            imagecopyresampled($out, $src, 0, 0, 0, 0, $tw, $th, $w, $h);

            ob_start();
            imagewebp($out, null, 78);
            $webp = (string) ob_get_clean();
            if ($webp === '') {
                return $path;
            }

            $new = self::DIRECTORY . '/background-' . time() . '.webp';
            $disk->put($new, $webp, 'public');
            $disk->delete($path);

            return $new;
        } catch (Throwable) {
            return $path;
        }
    }

    /** Phone photos are often stored sideways with an EXIF "rotate me" flag that GD ignores. */
    private function uprightPhoto(\GdImage $img, string $bytes): \GdImage
    {
        if (!function_exists('exif_read_data') || !str_starts_with($bytes, "\xFF\xD8")) {
            return $img;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle !== 0 ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }

    private function read(string $file): string
    {
        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    private function clamp(mixed $value, float $min, float $max): float
    {
        return max($min, min($max, (float) $value));
    }

    private function safePath(string $path): string
    {
        return preg_replace('/[^A-Za-z0-9._\/-]/', '', $path) ?? '';
    }
}
