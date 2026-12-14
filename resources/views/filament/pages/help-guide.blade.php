<x-filament-panels::page>
    <style>
        .omc-guide {
            --guide-blue: #3a35d1;
            --guide-soft-blue: #edf0ff;
            --guide-green: #0e9f6e;
            --guide-yellow: #f59e0b;
            --guide-red: #e11d48;
            color: #e5e7eb;
        }

        .omc-guide * { box-sizing: border-box; }
        .omc-guide__hero {
            position: relative;
            overflow: hidden;
            padding: 2rem;
            border: 1px solid rgba(99, 102, 241, .35);
            border-radius: 1.5rem;
            background: linear-gradient(135deg, #252347 0%, #15152a 54%, #1d1b3a 100%);
        }
        .omc-guide__hero::after {
            position: absolute;
            width: 18rem;
            height: 18rem;
            right: -5rem;
            bottom: -10rem;
            content: '';
            background: rgba(96, 92, 255, .24);
            border-radius: 999px;
            filter: blur(10px);
        }
        .omc-guide__eyebrow { color: #c7d2fe; font-size: .75rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .omc-guide__hero h1 { max-width: 47rem; margin: .5rem 0 .75rem; color: #fff; font-size: clamp(1.7rem, 4vw, 2.6rem); font-weight: 800; line-height: 1.06; }
        .omc-guide__hero p { position: relative; z-index: 1; max-width: 46rem; margin: 0; color: #d1d5db; font-size: 1rem; line-height: 1.6; }
        .omc-guide__quick { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: .65rem; margin-top: 1.25rem; }
        .omc-guide__quick a { border: 1px solid rgba(255,255,255,.19); border-radius: 999px; padding: .5rem .8rem; color: #fff; font-size: .82rem; font-weight: 700; text-decoration: none; background: rgba(255,255,255,.08); transition: transform .2s ease, background .2s ease; }
        .omc-guide__quick a:hover { transform: translateY(-2px); background: rgba(255,255,255,.16); }
        .omc-guide__steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .9rem; margin: 1.25rem 0; }
        .omc-guide__step { display: flex; gap: .75rem; align-items: center; padding: 1rem; border: 1px solid #323244; border-radius: 1rem; background: #1c1c25; }
        .omc-guide__number { display: grid; flex: 0 0 auto; width: 2rem; height: 2rem; place-items: center; border-radius: .7rem; color: #fff; font-weight: 800; background: var(--guide-blue); }
        .omc-guide__step strong { display: block; color: #fff; font-size: .9rem; }
        .omc-guide__step span { color: #a1a1aa; font-size: .78rem; }
        .omc-guide__section { scroll-margin-top: 1rem; margin-top: 1.65rem; }
        .omc-guide__section-heading { display: flex; gap: .8rem; align-items: center; margin-bottom: .8rem; }
        .omc-guide__section-heading .guide-icon { display: grid; width: 2.4rem; height: 2.4rem; place-items: center; border-radius: .8rem; font-size: 1.2rem; background: #292851; }
        .omc-guide__section-heading h2 { margin: 0; color: #fff; font-size: 1.35rem; font-weight: 800; }
        .omc-guide__section-heading p { margin: .15rem 0 0; color: #a1a1aa; font-size: .88rem; }
        .omc-guide__grid { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(18rem, .7fr); gap: 1rem; }
        .omc-guide__card { overflow: hidden; border: 1px solid #30303d; border-radius: 1.1rem; background: #1b1b24; }
        .omc-guide__card-body { padding: 1.2rem; }
        .omc-guide__card h3 { margin: 0 0 .7rem; color: #fff; font-size: 1rem; font-weight: 800; }
        .omc-guide__list { display: grid; gap: .55rem; padding: 0; margin: 0; list-style: none; }
        .omc-guide__list li { position: relative; padding-left: 1.35rem; color: #d4d4d8; font-size: .9rem; line-height: 1.48; }
        .omc-guide__list li::before { position: absolute; top: .35rem; left: 0; width: .52rem; height: .52rem; content: ''; border-radius: 999px; background: #818cf8; }
        .omc-guide__hint { margin-top: .9rem; padding: .8rem .9rem; border-radius: .8rem; color: #dbeafe; font-size: .84rem; line-height: 1.45; background: rgba(59, 130, 246, .13); border: 1px solid rgba(96,165,250,.25); }
        .omc-guide__warning { margin-top: .9rem; padding: .8rem .9rem; border-radius: .8rem; color: #fef3c7; font-size: .84rem; line-height: 1.45; background: rgba(245, 158, 11, .11); border: 1px solid rgba(245,158,11,.3); }
        .guide-window { padding: .75rem; border-bottom: 1px solid #30303d; background: #12121a; }
        .guide-window__top { display: flex; gap: .3rem; align-items: center; margin-bottom: .75rem; }
        .guide-window__dot { width: .5rem; height: .5rem; border-radius: 50%; background: #fb7185; }
        .guide-window__dot:nth-child(2) { background: #fbbf24; }
        .guide-window__dot:nth-child(3) { background: #34d399; }
        .guide-window__title { margin-left: .35rem; color: #a1a1aa; font-size: .7rem; }
        .guide-field { height: 2.05rem; margin-top: .5rem; border: 1px solid #444456; border-radius: .45rem; padding: .5rem .6rem; color: #9ca3af; font-size: .72rem; background: #20202b; }
        .guide-field--long { height: 3.6rem; }
        .guide-file { display: grid; min-height: 4.5rem; margin-top: .5rem; place-items: center; border: 1px dashed #696987; border-radius: .55rem; color: #a5b4fc; font-size: .75rem; background: rgba(99,102,241,.07); }
        .guide-button { display: inline-block; margin-top: .65rem; border-radius: .45rem; padding: .47rem .75rem; color: #fff; font-size: .7rem; font-weight: 800; background: var(--guide-blue); }
        .guide-toggle { display: inline-flex; gap: .45rem; align-items: center; margin-top: .55rem; color: #d4d4d8; font-size: .72rem; }
        .guide-toggle::before { width: 1.8rem; height: 1rem; content: ''; border-radius: 999px; background: #4f46e5; box-shadow: inset 0 0 0 2px rgba(255,255,255,.12); }
        .guide-status { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .3rem .55rem; font-size: .72rem; font-weight: 800; }
        .guide-status--draft { color: #fde68a; background: rgba(245,158,11,.13); }
        .guide-status--published { color: #86efac; background: rgba(34,197,94,.13); }
        .guide-status--cancelled { color: #fda4af; background: rgba(244,63,94,.14); }
        .guide-flow { display: grid; gap: .45rem; }
        .guide-flow__item { display: flex; gap: .65rem; align-items: flex-start; padding: .72rem; border-radius: .8rem; background: #242430; }
        .guide-flow__item b { display: grid; flex: 0 0 auto; width: 1.35rem; height: 1.35rem; place-items: center; border-radius: 50%; color: #fff; font-size: .7rem; background: #4f46e5; }
        .guide-flow__item span { color: #d4d4d8; font-size: .82rem; line-height: 1.4; }
        .omc-guide__choices { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: .75rem; margin-top: .95rem; }
        .guide-choice { padding: .9rem; border: 1px solid #353546; border-radius: .9rem; background: #20202a; }
        .guide-choice h4 { margin: 0 0 .35rem; color: #fff; font-size: .84rem; }
        .guide-choice p { margin: 0; color: #a1a1aa; font-size: .78rem; line-height: 1.45; }
        .guide-choice strong { color: #a5b4fc; }
        .guide-gallery { display: grid; grid-template-columns: repeat(3, 1fr); gap: .45rem; margin-top: .65rem; }
        .guide-gallery span { display: block; aspect-ratio: 1.35; border-radius: .5rem; background: linear-gradient(135deg, #6366f1, #c4b5fd); }
        .guide-gallery span:nth-child(2) { background: linear-gradient(135deg, #f59e0b, #fde68a); }
        .guide-gallery span:nth-child(3) { background: linear-gradient(135deg, #10b981, #a7f3d0); }
        .omc-guide__faq { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: .75rem; }
        .omc-guide details { border: 1px solid #323244; border-radius: .85rem; padding: .85rem .95rem; background: #1b1b24; }
        .omc-guide summary { cursor: pointer; color: #fff; font-size: .88rem; font-weight: 800; }
        .omc-guide details p { margin: .65rem 0 0; color: #b4b4be; font-size: .84rem; line-height: 1.5; }
        @media (max-width: 980px) { .omc-guide__grid { grid-template-columns: 1fr; } }
        @media (max-width: 720px) { .omc-guide__hero { padding: 1.3rem; } .omc-guide__steps, .omc-guide__choices, .omc-guide__faq { grid-template-columns: 1fr; } }
    </style>

    <div class="omc-guide">
        <section class="omc-guide__hero">
            <div class="omc-guide__eyebrow">Довідка для команди ОМЦ</div>
            <h1>Як керувати сайтом — просто, крок за кроком</h1>
            <p>Тут лише щоденна робота з контентом. Відкрий потрібний розділ у меню, внеси зміни, натисни <b>«Зберегти»</b> — і перевір результат на сайті.</p>
            <nav class="omc-guide__quick" aria-label="Розділи довідки">
                <a href="#home">Головна сторінка</a>
                <a href="#events">Івенти</a>
                <a href="#summaries">Підсумки</a>
                <a href="#smm">SMM і соцмережі</a>
                <a href="#team">Працівники</a>
                <a href="#documents">Документи</a>
                <a href="#holiday">Святкове оформлення</a>
                <a href="#security">Безпека входу</a>
                <a href="#help">Якщо щось не так</a>
            </nav>
        </section>

        <section class="omc-guide__steps" aria-label="Основний порядок роботи">
            <div class="omc-guide__step"><b class="omc-guide__number">1</b><div><strong>Відкрий розділ</strong><span>у меню ліворуч</span></div></div>
            <div class="omc-guide__step"><b class="omc-guide__number">2</b><div><strong>Додай або зміни дані</strong><span>поля з * — обов’язкові</span></div></div>
            <div class="omc-guide__step"><b class="omc-guide__number">3</b><div><strong>Збережи й перевір</strong><span>подивись результат на сайті</span></div></div>
        </section>

        <section id="home" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">🏠</span><div><h2>Головна сторінка та контакти</h2><p>Меню: «Головна сторінка» і «Футер».</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body">
                    <h3>Що тут можна змінити</h3>
                    <ul class="omc-guide__list">
                        <li><b>Банер</b> — велике фото на першому екрані. Для телефону додай окремий вертикальний банер.</li>
                        <li><b>Логотип</b> — використовується в шапці сайту та адміністративній панелі.</li>
                        <li><b>Адреса, телефон, email і Google Maps</b> — відображаються в «Контактах» і футері.</li>
                        <li><b>Соцмережі</b> — увімкни перемикач, встав повне посилання й збережи. Вимкнений перемикач приховає іконку на сайті.</li>
                        <li><b>Футер</b> — додай до 5 логотипів партнерів. Перетягуванням можна змінити їхній порядок.</li>
                    </ul>
                    <div class="omc-guide__hint">💡 Посилання завжди вставляй повністю, наприклад: <b>https://instagram.com/...</b></div>
                </div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Головна сторінка</span></div><div class="guide-file">🖼️ Натисни або перетягни банер</div><div class="guide-field">м. Полтава, адреса</div><div class="guide-field">+380 …</div><span class="guide-toggle">Показувати Instagram</span><span class="guide-button">ЗБЕРЕГТИ</span></div></aside>
            </div>
        </section>

        <section id="events" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">📅</span><div><h2>Івенти: анонс заходу</h2><p>Меню: «Івенти» → «Створити».</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body">
                    <h3>Створи анонс у такому порядку</h3>
                    <div class="guide-flow">
                        <div class="guide-flow__item"><b>1</b><span>Напиши коротку <strong>назву</strong>, зрозумілий опис, дату й час. Додай афішу або фото заходу.</span></div>
                        <div class="guide-flow__item"><b>2</b><span>За потреби увімкни <strong>«Показувати кнопку “Записатись”»</strong> і вибери тип реєстрації нижче.</span></div>
                        <div class="guide-flow__item"><b>3</b><span>Обери стан: <strong>«Чернетка»</strong> для перевірки або <strong>«Опубліковано»</strong>, щоб показати захід на сайті.</span></div>
                    </div>
                    <div class="omc-guide__choices">
                        <div class="guide-choice"><h4>Без реєстрації</h4><p>Залиш кнопку вимкненою. На картці буде лише інформація про захід.</p></div>
                        <div class="guide-choice"><h4>Форма сайту</h4><p>Вибери <strong>«Форма (ім’я, телефон, email)»</strong>. Заявки потрапляють у вкладку «Реєстрації» цього івенту.</p></div>
                        <div class="guide-choice"><h4>Google форма</h4><p>Встав повне посилання на форму. Кнопка відкриє Google форму; кількість заявок на сайті не показується.</p></div>
                    </div>
                    <div class="omc-guide__warning">⚠️ Захід з датою в минулому автоматично зникає з анонсів наступного дня. Якщо він уже відбувся — створи для нього підсумок.</div>
                </div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Створити івент</span></div><div class="guide-field">Назва заходу *</div><div class="guide-field guide-field--long">Опис заходу *</div><div class="guide-file">🖼️ Фото / афіша</div><span class="guide-toggle">Показувати кнопку «Записатись»</span><div class="guide-field">Статус: Опубліковано</div><span class="guide-button">СТВОРИТИ</span></div></aside>
            </div>
            <div class="omc-guide__grid" style="margin-top:1rem">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Як змінити дату або скасувати захід</h3><ul class="omc-guide__list"><li>Відкрий потрібний захід зі списку.</li><li>Угорі натисни <b>«Перенести івент»</b> або <b>«Скасувати івент»</b>.</li><li>Обов’язково вкажи причину. Увімкни показ причини на сайті, лише якщо вона має бути видимою відвідувачам.</li><li>Після перенесення захід автоматично стане на нове місце за датою. Скасований захід залишиться на своїй даті, але буде сірим і перекресленим.</li></ul></div></article>
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Реєстрації на захід</h3><ul class="omc-guide__list"><li>Відкрий івент → вкладка <b>«Реєстрації»</b>.</li><li>Там видно заявки з форми сайту; за потреби їх можна додати вручну.</li><li>Для Google Forms відкрий вкладку <b>«Відповіді»</b>, створи пов’язану Google-таблицю та встав її посилання в поле <b>«Таблиця відповідей Google Forms»</b>.</li><li>Колонки таблиці мають містити «ПІБ» або «Ім’я», а також за можливості «Електронна пошта» і «Номер телефону».</li><li>Заявки синхронізуються автоматично кожні 10 хвилин; у застосунку їх також можна оновити кнопкою з хмарою.</li><li>Вільні місця рахуються саме за записами в цій таблиці. Коли місць немає, кнопка запису на сайті стає недоступною.</li></ul><div class="omc-guide__hint">ОМЦ CRM не читає листи Gmail. Підключення дає доступ лише до Google Calendar і тих таблиць відповідей, які працівник сам прив’язав до заходів.</div></div></article>
            </div>
        </section>

        <section id="summaries" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">📝</span><div><h2>Підсумки заходів</h2><p>Меню: «Підсумки заходів». Тут можна оформити підсумок з анонсу або без нього.</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Підсумок заходу, який був в анонсах</h3><ul class="omc-guide__list"><li>Відкрий <b>«Підсумки заходів»</b> і знайди потрібний минулий захід.</li><li>У його рядку натисни <b>«Створити підсумок»</b> або <b>«Редагувати підсумок»</b>.</li><li>Заповни <b>«Текст підсумку»</b>, обери стан і, за потреби, додай обкладинку та фото.</li><li>Натисни <b>«Зберегти»</b>. Назва, дата й опис уже беруться з анонсу та на цій сторінці не змінюються.</li></ul><div class="omc-guide__hint">Історія створення, редагування та публікації зберігається автоматично разом з автором зміни.</div></div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Підсумок заходу</span></div><div class="guide-field guide-field--long">Текст підсумку *</div><div class="guide-field">Стан: Чернетка</div><div class="guide-gallery"><span></span><span></span><span></span></div><span class="guide-button">ЗБЕРЕГТИ</span></div></aside>
            </div>
            <div class="omc-guide__grid" style="margin-top:1rem">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Створити окремий підсумок без анонсу</h3><ul class="omc-guide__list"><li>Відкрий <b>«Підсумки заходів»</b> → натисни <b>«Створити підсумок без анонсу»</b>.</li><li>У блоці <b>«Дані заходу без анонсу»</b> заповни назву, дату проведення та короткий опис.</li><li>У блоці <b>«Підсумок заходу»</b> додай текст, обери стан, за потреби завантаж обкладинку й фото.</li><li>Натисни <b>«Зберегти підсумок»</b>. Анонс і форма реєстрації не створюються: матеріал потрапляє лише до підсумків.</li></ul><div class="omc-guide__hint">Ця дія доступна тим самим ролям, що й звичайні підсумки: адміністратору, редактору та контент-мейкеру.</div></div></article>
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Чернетка, публікація та фото</h3><ul class="omc-guide__list"><li><span class="guide-status guide-status--draft">Чернетка</span> не показується відвідувачам. Після першого збереження перевір її кнопкою <b>«Попередній перегляд»</b>.</li><li><span class="guide-status guide-status--published">Опубліковано</span> показує підсумок на сайті після збереження. Щоб тимчасово прибрати його, поверни стан <b>«Чернетка»</b>.</li><li>У <b>«Фотогалереї»</b> можна вибрати одразу кілька фото, максимум 30, а потім перетягнути їх у потрібному порядку.</li><li>Обкладинка необов’язкова. Для підсумку без анонсу, якщо її не додати, сайт використає перше фото з галереї.</li></ul></div></article>
            </div>
        </section>

        <section id="smm" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">📣</span><div><h2>SMM і поширення матеріалів</h2><p>Як підготувати анонс або підсумок для Facebook, Telegram, Instagram і TikTok.</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body">
                    <h3>Підготуй матеріал перед публікацією</h3>
                    <div class="guide-flow">
                        <div class="guide-flow__item"><b>1</b><span>У «Головній сторінці», івенті або підсумку знайди блок <strong>«SMM і прев’ю посилань»</strong>.</span></div>
                        <div class="guide-flow__item"><b>2</b><span>За бажанням заповни окремий <strong>заголовок</strong>, короткий опис і завантаж обкладинку <strong>1200 × 630 px</strong>. Якщо залишити поля порожніми, сайт візьме назву, опис і фото матеріалу автоматично.</span></div>
                        <div class="guide-flow__item"><b>3</b><span>Збережи. В івенті або підсумку натисни <strong>«Відкрити SMM-сторінку»</strong>, щоб побачити точне посилання для публікації.</span></div>
                    </div>
                    <div class="omc-guide__hint">💡 Для Facebook і Telegram найкраще працює горизонтальна обкладинка 1200 × 630 px з великим читабельним текстом.</div>
                    <div class="omc-guide__warning">⚠️ Не використовуй на SMM-обкладинці дрібний текст, важливі деталі біля країв або фото низької якості.</div>
                </div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">SMM і прев’ю посилань</span></div><div class="guide-field">Заголовок для соцмереж</div><div class="guide-field guide-field--long">Короткий опис до 200 символів</div><div class="guide-file">🖼️ Обкладинка 1200 × 630 px</div><span class="guide-button">ЗБЕРЕГТИ</span></div></aside>
            </div>
            <div class="omc-guide__grid" style="margin-top:1rem">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Як поширити</h3><ul class="omc-guide__list"><li>На сторінці анонсу або підсумку внизу є панель <b>«Поділитися»</b>.</li><li><b>Facebook</b> і <b>Telegram</b> відкривають вікно публікації одразу.</li><li>На телефоні кнопки <b>Instagram</b> і <b>TikTok</b> відкривають системне меню — обери потрібний застосунок.</li><li>На комп’ютері посилання копіюється, а Instagram або TikTok відкривається у новій вкладці. Встав посилання вручну в публікацію, профіль або сторіс.</li><li>Перед публікацією відкрий посилання в режимі інкогніто: так можна побачити, яке прев’ю отримає відвідувач.</li></ul></div></article>
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Важливо знати</h3><ul class="omc-guide__list"><li>Instagram і TikTok не дозволяють сайту автоматично створити пост або сторіс без офіційного підключення бізнес-акаунтів.</li><li>Після зміни обкладинки соцмережа може ще деякий час показувати старе прев’ю — це кеш самої соцмережі, не помилка сайту.</li><li>Для сторіс використовуй окреме вертикальне зображення 1080 × 1920 px, а посилання вставляй через наліпку «Посилання» у застосунку.</li></ul><div class="omc-guide__hint">Короткий порядок: <b>підготував → відкрив SMM-сторінку → перевірив прев’ю → поширив</b>.</div></div></article>
            </div>
        </section>

        <section id="team" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">👥</span><div><h2>Працівники та відділи команди</h2><p>Меню: «Працівники хабу».</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Додати або відредагувати працівника</h3><ul class="omc-guide__list"><li>Для нового працівника натисни <b>«Додати нового працівника»</b>. Щоб змінити наявного — натисни <b>«Редагувати»</b> у його рядку.</li><li>Заповни ім’я, прізвище та, за потреби, по батькові й короткий опис працівника.</li><li>Обери посаду й відділ зі списків. Нові посади створюються кнопкою <b>«Редагувати посади»</b>.</li><li>Додай портретне фото. У редакторі обріж його у пропорції <b>3:4</b>; підтримуються JPEG, PNG і WebP до 8 МБ.</li><li>Порядок карток на сайті змінюється перетягуванням рядків у списку працівників.</li></ul><div class="omc-guide__hint">Після збереження перевір картку в розділі «Команда» на головній сторінці сайту.</div></div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Працівник</span></div><div class="guide-file">👤 Фото 3 : 4</div><div class="guide-field">Ім’я та прізвище *</div><div class="guide-field">Опис працівника</div><div class="guide-field">Посада й відділ *</div><span class="guide-button">ЗБЕРЕГТИ</span></div></aside>
            </div>
            <div class="omc-guide__grid" style="margin-top:1rem">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Редагування відділів</h3><ul class="omc-guide__list"><li>Натисни <b>«Редагувати відділи»</b> над списком працівників. Ця кнопка доступна адміністратору та редактору.</li><li>Для кожного відділу можна змінити назву, опис і загальне фото або додати новий відділ.</li><li>Для розділу <b>«Адміністрація»</b> опис і фотослайдер не використовуються: після натискання на розділ працівники одразу відображаються без окремого пункту <b>«Склад відділу»</b>.</li><li>Перемикач <b>«Увімкнути фотослайдер»</b> показує галерею відділу на сайті. Можна завантажити до 20 фото, відредагувати їх і перетягнути для зміни порядку.</li><li>Якщо тимчасово вимкнути слайдер, завантажені фото не видаляються — вони просто не показуються на сайті.</li></ul></div></article>
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Загальне фото та безпечне збереження</h3><ul class="omc-guide__list"><li>Кнопка <b>«Редагувати загальне фото»</b> змінює широкий банер команди; рекомендована пропорція — <b>21:9</b>.</li><li>Фото працівника, відділу та слайдера можна попередньо переглянути й відкрити у вбудованому редакторі.</li><li>Якщо форма не збереглася через помилку в іншому полі, раніше завантажені фото залишаються на місці.</li><li>Перед видаленням посади або відділу переконайся, що вони не призначені працівникам.</li></ul></div></article>
            </div>
        </section>

        <section id="documents" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">📂</span><div><h2>Документи на сайті</h2><p>Меню: «Звітність», «Календарний план», «Статут».</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Просте правило для всіх документів</h3><ul class="omc-guide__list"><li>Натисни <b>«Створити»</b>, напиши зрозумілу назву та завантаж фінальний файл.</li><li>Для <b>звітності</b> додай рік; підтримуються PDF, Word та Excel.</li><li>Для <b>календарного плану</b> заповни назву та рік; підтримуються PDF, Word та Excel.</li><li>Для <b>статуту</b> додай назву й файл PDF або Word.</li><li>Перед завантаженням перейменуй файл зрозуміло: <b>zvit-2026.pdf</b>, а не <b>final_new_2.pdf</b>.</li></ul><div class="omc-guide__hint">Після збереження документ одразу можна відкрити або завантажити зі списку в адмінці.</div></div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Новий документ</span></div><div class="guide-field">Назва документа *</div><div class="guide-field">Рік: 2026 *</div><div class="guide-file">📄 PDF / DOCX / XLSX</div><span class="guide-button">СТВОРИТИ</span></div></aside>
            </div>
        </section>

        <section id="holiday" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">❄️</span><div><h2>Святкове оформлення</h2><p>На головній сторінці адмін-панелі. Доступно лише AdminPro.</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Логотипи та зимовий декор</h3><ul class="omc-guide__list"><li><b>«Святкові логотипи»</b> вмикає логотипи за календарем свят. Якщо обидва перемикачі ввімкнені, в інші дні показується зимове лого. Якщо святкові логотипи вимкнені, лого лишається звичайним.</li><li>Наведи курсор на тематичний логотип — з’явиться привітання або назва оформлення.</li><li><b>«Гірлянда і сніг»</b> окремо вмикає легку гірлянду під шапкою та декоративний сніг на всіх публічних сторінках.</li><li>У полі <b>«Інтенсивність снігу»</b> вибери легку, помірну або посилену й натисни <b>«Зберегти»</b>. Вибір діятиме після ввімкнення зимового декору. На телефонах у кожному режимі менше сніжинок.</li><li>Сніг не перекриває кнопки й не заважає натисканням. Для користувачів із вимкненими анімаціями рух снігу автоматично не запускається.</li></ul><div class="omc-guide__hint">Онови відкриту сторінку сайту, щоб побачити результат.</div></div></article>
                <aside class="omc-guide__card"><div class="guide-window"><div class="guide-window__top"><i class="guide-window__dot"></i><i class="guide-window__dot"></i><i class="guide-window__dot"></i><span class="guide-window__title">Святкове оформлення</span></div><span class="guide-toggle">✨ Святкові логотипи</span><span class="guide-toggle">❄️ Гірлянда і сніг</span><div class="guide-file">Лише для AdminPro</div></div></aside>
            </div>
        </section>

        <section id="security" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">🔐</span><div><h2>Безпека входу та 2FA</h2><p>Одноразові коди захищають і веб-адмінку, і мобільний ОМЦ CRM.</p></div></div>
            <div class="omc-guide__grid">
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Вхід у веб-адмінку з уже увімкненою 2FA</h3><ul class="omc-guide__list"><li>Введи email і пароль на сторінці входу.</li><li>На наступному кроці <b>«Застосунок-автентифікатор»</b> введи актуальний 6-значний код.</li><li>Якщо телефон недоступний, у це саме поле можна вставити <b>один невикористаний резервний код</b>.</li><li>Кожен резервний код одноразовий. Не надсилай коди іншим людям і не зберігай їх у спільному чаті.</li></ul><div class="omc-guide__warning">Якщо немає ані застосунку-автентифікатора, ані резервних кодів, звернися до AdminPro. Не створюй новий обліковий запис замість відновлення доступу.</div></div></article>
                <article class="omc-guide__card"><div class="omc-guide__card-body"><h3>Нове налаштування 2FA в мобільному ОМЦ CRM</h3><ul class="omc-guide__list"><li>Відкрий <b>«Профіль» → «Двофакторна автентифікація»</b>.</li><li>Натисни <b>«Налаштувати 2FA»</b> і введи свій <b>поточний пароль</b>. Лише після перевірки застосунок покаже секретний QR-код.</li><li>Відскануй QR-код у Google Authenticator, 2FAS, Authy або іншому TOTP-застосунку.</li><li>Введи 6-значний код у ОМЦ CRM, підтвердь увімкнення та обов’язково збережи видані резервні коди.</li></ul><div class="omc-guide__hint">Якщо застосунок не просить поточний пароль перед QR-кодом, онови ОМЦ CRM до актуальної версії.</div></div></article>
            </div>

            @if (config('crm_geo.enabled'))
                <div class="omc-guide__card" style="margin-top:1rem"><div class="omc-guide__card-body"><h3>Доступ до CRM за регіоном</h3><ul class="omc-guide__list"><li>Географічне обмеження діє для адмін-панелі та мобільного ОМЦ CRM; публічний сайт залишається доступним відвідувачам.</li><li>Якщо бачиш повідомлення <b>«Доступ до CRM недоступний із цієї мережі»</b>, вимкни сторонній VPN або проксі та повтори вхід зі своєї звичайної захищеної мережі.</li><li>Якщо ти перебуваєш у робочому регіоні, але доступ не відновився, передай AdminPro текст помилки й назву мережі. Не надсилай пароль, код 2FA чи резервні коди.</li></ul></div></div>
            @endif
        </section>

        <section id="help" class="omc-guide__section">
            <div class="omc-guide__section-heading"><span class="guide-icon">💡</span><div><h2>Якщо щось не так</h2><p>Спочатку перевір ці прості причини.</p></div></div>
            <div class="omc-guide__faq">
                <details><summary>Івент не видно на сайті</summary><p>Перевір, що обрано «Опубліковано», дата заходу ще не минула, а сторінку сайту оновлено. Чернетки відвідувачі не бачать.</p></details>
                <details><summary>Не видно підсумок заходу</summary><p>Перевір стан підсумку: має бути «Опубліковано». Чернетка доступна лише в адмінці та через попередній перегляд.</p></details>
                <details><summary>Іконка соцмережі не з’явилась</summary><p>У «Головній сторінці» увімкни перемикач цієї мережі, встав посилання з https:// та натисни «Зберегти».</p></details>
                <details><summary>Фото виглядає розтягнутим</summary><p>Завантаж інше фото або обріж його у вбудованому редакторі. Для працівників використовуй вертикальне фото 3:4.</p></details>
                <details><summary>Зміни в команді не видно на сайті</summary><p>Перевір, що натиснуто «Зберегти», онови головну сторінку сайту й прокрути до розділу «Команда». Для слайдера відділу також має бути ввімкнений перемикач «Увімкнути фотослайдер».</p></details>
            </div>
        </section>
    </div>
</x-filament-panels::page>
