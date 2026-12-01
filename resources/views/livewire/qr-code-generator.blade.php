<div class="grid gap-8 lg:grid-cols-[1fr_380px]">
    {{-- Panneau de configuration --}}
    <div class="space-y-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        {{-- Lien --}}
        <div>
            <label for="url" class="block text-sm font-semibold text-slate-800">Lien à encoder</label>
            <input id="url" type="url" wire:model.live.debounce.400ms="url"
                   placeholder="https://exemple.com"
                   class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-2.5 text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            @error('url') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Préréglages --}}
        <div>
            <p class="text-sm font-semibold text-slate-800">Thèmes rapides</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($presets as $i => $preset)
                    <button type="button" wire:click="applyPreset({{ $i }})"
                            class="flex items-center gap-2 rounded-full border border-slate-200 px-3 py-1.5 text-sm text-slate-700 hover:border-indigo-400 hover:bg-indigo-50">
                        <span class="flex h-4 w-4 overflow-hidden rounded-full ring-1 ring-slate-300">
                            <span class="w-1/2" style="background: {{ $preset['fg'] }}"></span>
                            <span class="w-1/2" style="background: {{ $preset['bg'] }}"></span>
                        </span>
                        {{ $preset['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Couleurs principales --}}
        <div class="grid gap-4 sm:grid-cols-[1fr_auto_1fr] sm:items-end">
            <x-color-field model="foreground" label="Couleur du QR code" :value="$foreground" />

            <button type="button" wire:click="swapColors" title="Inverser les couleurs"
                    class="mb-0.5 justify-self-center rounded-lg border border-slate-200 p-2.5 text-slate-500 hover:bg-slate-50 hover:text-indigo-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                </svg>
            </button>

            <x-color-field model="background" label="Couleur de fond" :value="$background" />
        </div>

        @if ($this->contrast !== null && $this->contrast < 3)
            <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                Contraste faible ({{ $this->contrast }}:1) — le QR code risque d'être difficile à scanner.
                Choisissez un premier plan plus foncé que le fond.
            </div>
        @endif

        {{-- Dégradé --}}
        <div class="rounded-xl border border-slate-200 p-4">
            <label class="flex cursor-pointer items-center justify-between">
                <span class="text-sm font-semibold text-slate-800">Dégradé de couleur</span>
                <input type="checkbox" wire:model.live="useGradient" class="h-5 w-5 rounded accent-indigo-600">
            </label>

            @if ($useGradient)
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-color-field model="gradientEnd" label="Couleur de fin" :value="$gradientEnd" />
                    <div>
                        <label for="gradientType" class="block text-sm font-medium text-slate-700">Direction</label>
                        <select id="gradientType" wire:model.live="gradientType"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:border-indigo-500 focus:outline-none">
                            <option value="diagonal">Diagonal</option>
                            <option value="horizontal">Horizontal</option>
                            <option value="vertical">Vertical</option>
                            <option value="radial">Radial</option>
                        </select>
                    </div>
                </div>
            @endif
        </div>

        {{-- Yeux --}}
        <div class="rounded-xl border border-slate-200 p-4">
            <label class="flex cursor-pointer items-center justify-between">
                <span class="text-sm font-semibold text-slate-800">Couleur distincte pour les coins</span>
                <input type="checkbox" wire:model.live="customEyes" class="h-5 w-5 rounded accent-indigo-600">
            </label>

            @if ($customEyes)
                <div class="mt-4 sm:w-1/2">
                    <x-color-field model="eyeColor" label="Couleur des coins" :value="$eyeColor" />
                </div>
            @endif
        </div>

        {{-- Taille et marge --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="size" class="flex justify-between text-sm font-medium text-slate-700">
                    Taille <span class="text-slate-500">{{ $size }} px</span>
                </label>
                <input id="size" type="range" min="100" max="1000" step="50" wire:model.live.debounce.200ms="size"
                       class="mt-2 w-full accent-indigo-600">
            </div>
            <div>
                <label for="margin" class="flex justify-between text-sm font-medium text-slate-700">
                    Marge <span class="text-slate-500">{{ $margin }}</span>
                </label>
                <input id="margin" type="range" min="0" max="10" wire:model.live.debounce.200ms="margin"
                       class="mt-2 w-full accent-indigo-600">
            </div>
        </div>
    </div>

    {{-- Aperçu --}}
    <div class="lg:sticky lg:top-8 lg:self-start">
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200"
             x-data="qrDownloader">
            <p class="text-sm font-semibold text-slate-800">Aperçu</p>

            <div class="relative mt-4 flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-[repeating-conic-gradient(#f1f5f9_0_25%,#fff_0_50%)] bg-[length:20px_20px] ring-1 ring-slate-200">
                @if ($this->svg)
                    <div x-ref="qr" class="w-full [&>svg]:h-auto [&>svg]:w-full">{!! $this->svg !!}</div>
                @else
                    <p class="px-6 text-center text-sm text-slate-500">Saisissez un lien valide pour générer le QR code.</p>
                @endif

                <div wire:loading.flex class="absolute inset-0 items-center justify-center bg-white/60">
                    <svg class="h-8 w-8 animate-spin text-indigo-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" @click="downloadPng" @disabled(! $this->svg)
                        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-40">
                    Télécharger PNG
                </button>
                <button type="button" @click="downloadSvg" @disabled(! $this->svg)
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">
                    Télécharger SVG
                </button>
            </div>
        </div>
    </div>
</div>

