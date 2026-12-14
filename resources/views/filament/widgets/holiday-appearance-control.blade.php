<x-filament::widget>
    <style>
        .holiday-control { padding: 24px; border: 1px solid rgba(96, 165, 250, .32); border-radius: 18px; background: linear-gradient(135deg, #171b2b, #17171f 58%, #20213a); box-shadow: 0 10px 28px rgba(0, 0, 0, .16); }
        .holiday-control__heading { display: flex; gap: 12px; align-items: center; margin-bottom: 18px; }
        .holiday-control__heading span { font-size: 28px; }
        .holiday-control__heading h2 { margin: 0; color: #fff; font-size: 18px; font-weight: 800; }
        .holiday-control__heading p { margin: 3px 0 0; color: #a5b4fc; font-size: 13px; }
        .holiday-control__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .holiday-control__item { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 18px; padding: 18px; border: 1px solid #313442; border-radius: 14px; background: rgba(17, 19, 29, .82); }
        .holiday-control__state { color: #fff; font-size: 15px; font-weight: 800; }
        .holiday-control__state small { display: block; margin-top: 5px; color: #9ca3af; font-size: 12px; font-weight: 500; line-height: 1.45; }
        .holiday-control__button { flex: 0 0 auto; min-width: 150px; min-height: 44px; padding: 10px 16px; border: 0; border-radius: 10px; color: #fff; cursor: pointer; font-weight: 800; transition: transform .18s ease, filter .18s ease; }
        .holiday-control__button:hover { transform: translateY(-1px); filter: brightness(1.08); }
        .holiday-control__button:focus-visible { outline: 3px solid #fbbf24; outline-offset: 3px; }
        .holiday-control__button:disabled { cursor: wait; opacity: .6; }
        .holiday-control__button--on { background: #dc2626; }
        .holiday-control__button--off { background: #16a34a; }
        .holiday-control__intensity { grid-column: 1 / -1; flex-wrap: wrap; }
        .holiday-control__intensity .holiday-control__state { flex: 1 1 230px; }
        .holiday-control__field { flex: 0 1 190px; }
        .holiday-control__select { width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid #686d82; border-radius: 10px; background: #202336; color: #fff; }
        .holiday-control__select:focus-visible { outline: 3px solid #fbbf24; outline-offset: 3px; }
        .holiday-control__select:disabled { opacity: .6; }
        .holiday-control__error { color: #fca5a5; font-size: 13px; }
        .holiday-control__button--save { background: #4347a2; }
        @media (max-width: 900px) { .holiday-control__grid { grid-template-columns: 1fr; } }
        @media (max-width: 560px) { .holiday-control__item { align-items: stretch; flex-direction: column; } .holiday-control__button { width: 100%; } .holiday-control__intensity .holiday-control__state, .holiday-control__field { flex-basis: auto; } }
    </style>

    <section class="holiday-control">
        <div class="holiday-control__heading">
            <span aria-hidden="true">✨</span>
            <div>
                <h2>Святкове оформлення сайту</h2>
                <p>Керування доступне лише AdminPro.</p>
            </div>
        </div>

        <div class="holiday-control__grid">
            <div class="holiday-control__item">
                <div class="holiday-control__state">
                    Святкові логотипи: {{ $holidayLogosEnabled ? 'увімкнено' : 'вимкнено' }}
                    <small>На свята логотип змінюється за календарем. В інші дні зимове лого показується, коли ввімкнено обидва перемикачі.</small>
                </div>
                <button type="button" wire:click="toggleHolidayLogos" wire:loading.attr="disabled" wire:target="toggleHolidayLogos" class="holiday-control__button {{ $holidayLogosEnabled ? 'holiday-control__button--on' : 'holiday-control__button--off' }}">
                    {{ $holidayLogosEnabled ? 'Вимкнути' : 'Увімкнути' }}
                </button>
            </div>

            <div class="holiday-control__item">
                <div class="holiday-control__state">
                    Гірлянда і сніг: {{ $winterDecorEnabled ? 'увімкнено' : 'вимкнено' }}
                    <small>Легка гірлянда під шапкою та декоративний сніг на всіх публічних сторінках.</small>
                </div>
                <button type="button" wire:click="toggleWinterDecor" wire:loading.attr="disabled" wire:target="toggleWinterDecor" class="holiday-control__button {{ $winterDecorEnabled ? 'holiday-control__button--on' : 'holiday-control__button--off' }}">
                    {{ $winterDecorEnabled ? 'Вимкнути' : 'Увімкнути' }}
                </button>
            </div>

            <form class="holiday-control__item holiday-control__intensity" wire:submit="saveSnowIntensity">
                <div class="holiday-control__state">
                    <label for="site-snow-intensity">Інтенсивність снігу</label>
                    <small id="site-snow-intensity-hint">Діє, коли ввімкнено гірлянду і сніг. На телефонах сніжинок менше в кожному режимі.</small>
                </div>
                <div class="holiday-control__field">
                    <select
                        id="site-snow-intensity"
                        class="holiday-control__select"
                        wire:model="snowIntensity"
                        wire:loading.attr="disabled"
                        wire:target="saveSnowIntensity"
                        aria-describedby="site-snow-intensity-hint{{ $errors->has('snowIntensity') ? ' site-snow-intensity-error' : '' }}"
                        @error('snowIntensity') aria-invalid="true" @enderror
                    >
                        @foreach (\App\Enums\SnowIntensity::cases() as $preset)
                            <option value="{{ $preset->value }}">{{ $preset->label() }}</option>
                        @endforeach
                    </select>
                    @error('snowIntensity')
                        <p id="site-snow-intensity-error" class="holiday-control__error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="saveSnowIntensity" class="holiday-control__button holiday-control__button--save">
                    Зберегти
                </button>
            </form>
        </div>
    </section>
</x-filament::widget>
