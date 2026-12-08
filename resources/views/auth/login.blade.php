<!DOCTYPE html>
<html lang="id" class="h-full bg-[#FAF9F6]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — MBG SmartWaste (Surabaya–Sidoarjo)</title>

    <script>
        (function () {
            var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!rm && typeof IntersectionObserver !== 'undefined') {
                document.documentElement.classList.add('mbg-motion-ready');
            }
        })();
    </script>

    <!-- Editorial & Technical Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', '-apple-system', 'sans-serif'],
                            editorial: ['"Instrument Serif"', 'Georgia', 'serif'],
                            mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                        }
                    }
                }
            };
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-[#FAF9F6] text-[#141413] antialiased"
      x-data="mbgLoginForm({
          hasErrors: {{ $errors->any() || session('error') ? 'true' : 'false' }},
          initialEmail: @js(old('email', ''))
      })"
      @pageshow.window="isSubmitting = false">

    <main class="min-h-screen flex flex-col lg:flex-row">

        <!-- Left Architectural Editorial Canvas (Obsidian Pine #0B1915, Zero Generic Feature Cards) -->
        <section class="sl-grain relative bg-[#0B1915] text-white px-5 py-4 sm:px-8 sm:py-5 lg:w-[50%] xl:w-[52%] lg:p-14 xl:p-16 flex flex-col justify-between overflow-hidden flex-shrink-0">

            <!-- Fine Architectural Coordinate Hairlines (Static Precision, Zero Noisy Animations) -->
            <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
                 style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 72px 72px;"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-32 w-[460px] h-[460px] rounded-full opacity-25" aria-hidden="true"
                 style="background: radial-gradient(circle, rgba(16,112,85,0.45) 0%, transparent 70%);"></div>

            <!-- Brand Bar -->
            <div class="relative z-10 flex items-center justify-between gap-3">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3 focus:outline-none">
                    <div class="w-9 h-9 rounded-[10px] bg-white/10 border border-white/15 flex items-center justify-center text-white flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </div>
                    <div>
                        <span class="font-semibold text-sm tracking-[-0.02em] block leading-tight">MBG SmartWaste</span>
                        <span class="text-[10px] font-mono text-white/55 tracking-wider uppercase block">Ledger Logistik Pangan</span>
                    </div>
                </a>

                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/[0.06] border border-white/10 text-[10.5px] font-mono text-white/80 whitespace-nowrap">
                    <span class="mbg-live-pulse w-1.5 h-1.5 rounded-full bg-[#34D399] text-[#34D399]"></span>
                    <span>SBY &ndash; SDA</span>
                </div>
            </div>

            <!-- Desktop Editorial Statement & Hairline Operational Index -->
            <div class="hidden lg:block relative z-10 my-auto py-12 max-w-xl" data-reveal-group>
                <p data-reveal class="font-mono text-[11px] uppercase tracking-[0.14em] text-emerald-300/80 mb-5">
                    Tata Kelola Makan Bergizi Gratis &middot; SDG 12
                </p>

                <h1 class="sl-mask-reveal font-editorial text-[3.35rem] xl:text-[3.9rem] font-normal leading-[1.03] tracking-[-0.015em] text-white">
                    Setiap porsi tercatat,<br>
                    setiap sisa <em class="italic text-emerald-200">terkendali.</em>
                </h1>

                <p data-reveal class="mt-6 text-[13.5px] text-white/65 leading-relaxed max-w-md">
                    Ruang kendali harian untuk dapur SPPG, armada logistik, dan sekolah penerima manfaat di koridor operasional Surabaya–Sidoarjo.
                </p>

                <!-- Architectural Numbered Hairline Ledger (Zero Cliché Cards) -->
                <div data-reveal class="mt-12 border-t border-white/12 divide-y divide-white/10">
                    <div class="py-3.5 flex items-baseline justify-between gap-4">
                        <div class="flex items-baseline gap-4 min-w-0">
                            <span class="font-mono text-[11px] text-emerald-300/70">01</span>
                            <span class="text-xs font-medium text-white">Produksi Dapur SPPG</span>
                        </div>
                        <span class="text-[11px] text-white/50 truncate">Realisasi porsi &amp; kapasitas harian</span>
                    </div>
                    <div class="py-3.5 flex items-baseline justify-between gap-4">
                        <div class="flex items-baseline gap-4 min-w-0">
                            <span class="font-mono text-[11px] text-emerald-300/70">02</span>
                            <span class="text-xs font-medium text-white">Distribusi &amp; Peta 3D</span>
                        </div>
                        <span class="text-[11px] text-white/50 truncate">Pelacakan rute &amp; serah terima sekolah</span>
                    </div>
                    <div class="py-3.5 flex items-baseline justify-between gap-4">
                        <div class="flex items-baseline gap-4 min-w-0">
                            <span class="font-mono text-[11px] text-emerald-300/70">03</span>
                            <span class="text-xs font-medium text-white">Audit Limbah &amp; Wadah</span>
                        </div>
                        <span class="text-[11px] text-white/50 truncate">Bukti foto, kuota cerdas &amp; ompreng kembali</span>
                    </div>
                </div>
            </div>

            <!-- Desktop Coordinate Footer -->
            <div class="hidden lg:flex relative z-10 pt-5 border-t border-white/10 items-center justify-between text-[11px] font-mono text-white/45">
                <span>07&deg;15&apos;27&quot;S &middot; 112&deg;45&apos;08&quot;E</span>
                <span>RBAC &middot; ADMIN / SPPG / SEKOLAH</span>
            </div>
        </section>

        <!-- Right Warm Paper Studio Form -->
        <section class="flex-1 flex items-start lg:items-center justify-center px-5 py-7 sm:px-8 sm:py-10 lg:px-14 xl:px-20 bg-[#FAF9F6]">
            <div class="w-full max-w-[390px]" data-reveal-group>

                <div data-reveal>
                    <p class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-[#0D5C46] font-medium">
                        Akses Portal Operasional
                    </p>
                    <h2 class="mt-2 text-2xl sm:text-[28px] font-semibold tracking-[-0.03em] text-[#141413] leading-tight">
                        Masuk ke ruang kerja
                    </h2>
                    <p class="mt-1.5 text-[13px] text-[#575651]">
                        Gunakan kredensial instansi untuk mengakses antrean kerja sesuai peran Anda.
                    </p>
                </div>

                @if(session('success'))
                    <div role="status" class="mt-5 rounded-xl border border-[#D4EAE0] bg-[#EDF5F1] px-3.5 py-3 text-xs text-[#094534] flex items-center gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46] flex-shrink-0"></span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-3 text-xs text-[#C23030] flex items-center gap-2.5 animate-shake-x">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#C23030] flex-shrink-0"></span>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form action="{{ route('login.post') }}"
                      method="POST"
                      @submit="onFormSubmit($event)"
                      :class="shakeForm ? 'animate-shake-x' : ''"
                      class="mt-7 space-y-4">
                    @csrf

                    <div data-reveal>
                        <label for="email"
                               class="mb-1.5 block text-xs font-medium transition-colors"
                               :class="focusedField === 'email' ? 'text-[#0D5C46]' : 'text-[#141413]'">
                            Alamat Email
                        </label>
                        <input id="email"
                               x-ref="emailInput"
                               name="email"
                               type="email"
                               x-model="email"
                               @focus="focusedField = 'email'"
                               @blur="focusedField = null"
                               autocomplete="username"
                               required
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                               :class="highlightFields ? 'mbg-field-highlight' : ''"
                               class="sl-input w-full h-11 px-3.5 text-sm sm:text-[13px] placeholder-[#8C8A82] {{ $errors->has('email') ? 'border-[#C23030] bg-red-50/30 animate-shake-x' : '' }}"
                               placeholder="nama@mbg.test">
                        @error('email')
                            <p id="email-error" role="alert" class="mt-1.5 text-[11px] font-medium text-[#C23030] animate-shake-x">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-reveal>
                        <label for="password"
                               class="mb-1.5 block text-xs font-medium transition-colors"
                               :class="focusedField === 'password' ? 'text-[#0D5C46]' : 'text-[#141413]'">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input id="password"
                                   x-ref="passwordInput"
                                   name="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   x-model="password"
                                   @focus="focusedField = 'password'"
                                   @blur="focusedField = null"
                                   autocomplete="current-password"
                                   required
                                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                   :class="highlightFields ? 'mbg-field-highlight' : ''"
                                   class="sl-input w-full h-11 pl-3.5 pr-11 text-sm sm:text-[13px] placeholder-[#8C8A82] {{ $errors->has('password') ? 'border-[#C23030] bg-red-50/30 animate-shake-x' : '' }}"
                                   placeholder="Masukkan kata sandi">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="btn-press absolute inset-y-0 right-0 w-11 flex items-center justify-center text-[#8C8A82] hover:text-[#141413] rounded-r-[10px] focus:outline-none"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" role="alert" class="mt-1.5 text-[11px] font-medium text-[#C23030] animate-shake-x">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-reveal class="flex items-center justify-between text-xs pt-0.5">
                        <label class="inline-flex items-center gap-2 text-[#575651] cursor-pointer select-none min-h-[32px]">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#D4D1C7] text-[#0D5C46] focus:ring-[#0D5C46]" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat sesi di peramban ini</span>
                        </label>
                    </div>

                    <div data-reveal class="pt-1">
                        <button type="submit"
                                data-no-morph
                                :disabled="isSubmitting"
                                class="sl-btn-ink btn-press w-full h-11 rounded-[10px] px-4 text-[13px] font-semibold flex items-center justify-center gap-2 disabled:opacity-80 disabled:cursor-wait">
                            <svg x-show="isSubmitting" x-cloak class="animate-spin h-4 w-4 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5"></circle>
                                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Memverifikasi...' : 'Masuk ke Portal'">Masuk ke Portal</span>
                            <svg x-show="!isSubmitting" class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </button>
                    </div>
                </form>

                <!-- Local Quick-Fill Role Strip (app()->isLocal() ONLY) -->
                @if(app()->isLocal())
                <div data-reveal class="mt-7 pt-6 border-t border-[#E7E5DE]">
                    <div class="flex items-center justify-between mb-2.5">
                        <button type="button"
                                @click="showDemoPanel = !showDemoPanel"
                                :aria-expanded="showDemoPanel.toString()"
                                class="inline-flex items-center gap-2 text-xs font-semibold text-[#141413] focus:outline-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>
                            <span>Akun Uji Cepat</span>
                            <svg class="w-3.5 h-3.5 text-[#8C8A82] transition-transform duration-200" :class="showDemoPanel ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </button>
                        <span class="font-mono text-[10px] text-[#8C8A82]">pw: password</span>
                    </div>

                    <div x-show="showDemoPanel"
                         x-cloak
                         x-transition:enter="mbg-sheet-transition"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="grid grid-cols-3 gap-2">
                        <button type="button"
                                @click="fillDemo('admin@mbg.test', 'password')"
                                :class="email === 'admin@mbg.test' ? 'border-[#0D5C46] bg-[#EDF5F1]' : 'border-[#E7E5DE] bg-white hover:border-[#D4D1C7]'"
                                class="btn-press min-h-[48px] text-left px-3 py-2 rounded-[10px] border transition-colors overflow-hidden">
                            <span class="text-xs font-semibold text-[#141413] block truncate">Admin</span>
                            <span class="text-[10px] text-[#8C8A82] font-mono block truncate">admin@mbg</span>
                        </button>

                        <button type="button"
                                @click="fillDemo('sppg@mbg.test', 'password')"
                                :class="email === 'sppg@mbg.test' ? 'border-[#0D5C46] bg-[#EDF5F1]' : 'border-[#E7E5DE] bg-white hover:border-[#D4D1C7]'"
                                class="btn-press min-h-[48px] text-left px-3 py-2 rounded-[10px] border transition-colors overflow-hidden">
                            <span class="text-xs font-semibold text-[#141413] block truncate">Petugas SPPG</span>
                            <span class="text-[10px] text-[#8C8A82] font-mono block truncate">sppg@mbg</span>
                        </button>

                        <button type="button"
                                @click="fillDemo('sekolah@mbg.test', 'password')"
                                :class="email === 'sekolah@mbg.test' ? 'border-[#0D5C46] bg-[#EDF5F1]' : 'border-[#E7E5DE] bg-white hover:border-[#D4D1C7]'"
                                class="btn-press min-h-[48px] text-left px-3 py-2 rounded-[10px] border transition-colors overflow-hidden">
                            <span class="text-xs font-semibold text-[#141413] block truncate">Petugas Sekolah</span>
                            <span class="text-[10px] text-[#8C8A82] font-mono block truncate">sekolah@mbg</span>
                        </button>
                    </div>
                </div>
                @endif

                <p class="mt-8 text-[11px] font-mono text-[#8C8A82]">
                    &copy; {{ date('Y') }} MBG SmartWaste &middot; Surabaya–Sidoarjo
                </p>
            </div>
        </section>
    </main>

    <script>
        function mbgLoginForm(opts = {}) {
            return {
                email: opts.initialEmail || '',
                password: '',
                showPassword: false,
                isSubmitting: false,
                focusedField: null,
                highlightFields: false,
                shakeForm: false,
                showDemoPanel: true,
                fillDemo(demoEmail, demoPass) {
                    this.email = demoEmail;
                    this.password = demoPass;
                    this.highlightFields = false;
                    this.$nextTick(() => {
                        this.highlightFields = true;
                        setTimeout(() => { this.highlightFields = false; }, 540);
                    });
                },
                onFormSubmit(event) {
                    if (!this.email || !this.password) {
                        event.preventDefault();
                        this.shakeForm = true;
                        setTimeout(() => { this.shakeForm = false; }, 220);
                        return;
                    }
                    this.isSubmitting = true;
                }
            };
        }
    </script>
</body>
</html>
