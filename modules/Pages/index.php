<?php
/**
 * Главная страница (лэндинг).
 *
 * Содержит:
 * - hero‑слайдер с тремя информационными экранами,
 * - секции «О проекте», «Востребованность», «Цели проекта», «Структура»,
 * - призыв к действию (CTA).
 *
 * Слайдер реализован на чистом JavaScript с автоматическим переключением,
 * возможностью ручного листания и остановкой при наведении.
 */

require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Предзагрузка фоновых изображений слайдера – ускоряет первое отображение -->
<link rel="preload" as="image" href="assets/images/hero-slide-1.jpg" fetchpriority="high">
<link rel="preload" as="image" href="assets/images/hero-slide-2.jpg" fetchpriority="high">
<link rel="preload" as="image" href="assets/images/hero-slide-3.jpg" fetchpriority="high">

<!-- ---------- Hero‑слайдер ---------- -->
<section class="hero-slider">
    <div class="slider" id="hero-slider">
        <!-- Слайд 1 (активен по умолчанию) -->
        <div class="slide active" style="background-image: url('assets/images/hero-slide-1.jpg');">
            <div class="slide-overlay">
                <div class="slide-content">
                    <h1>Когнитивная тренировка для развития памяти, внимания и мышления</h1>
                    <p>Интерактивная платформа для тех, кто хочет улучшить концентрацию, научиться запоминать и мыслить более структурно.</p>
                </div>
            </div>
        </div>

        <!-- Слайд 2 -->
        <div class="slide" style="background-image: url('assets/images/hero-slide-2.jpg');">
            <div class="slide-overlay">
                <div class="slide-content">
                    <h2>«Мы становимся тем, на что направляем своё внимание»</h2>
                    <p>Проект помогает вернуть контроль над вниманием и перейти от хаотичного потребления информации к осознанному обучению.</p>
                </div>
            </div>
        </div>

        <!-- Слайд 3 -->
        <div class="slide" style="background-image: url('assets/images/hero-slide-3.jpg');">
            <div class="slide-overlay">
                <div class="slide-content">
                    <h2>Память, внимание и мышление — навыки, которые можно тренировать</h2>
                    <p>Каждый модуль построен как практический маршрут: короткая теория, упражнение, прохождение и постепенное развитие навыка.</p>
                </div>
            </div>
        </div>

        <!-- Кнопки ручного листания -->
        <button class="slider-btn prev" id="prev-btn">&#10094;</button>
        <button class="slider-btn next" id="next-btn">&#10095;</button>
    </div>
</section>

<!-- ---------- Секция «О проекте» ---------- -->
<section class="landing-section">
    <div class="landing-grid two-columns">
        <div class="card landing-card">
            <h2>О проекте</h2>
            <p>
                Данный веб‑сайт представляет собой обучающую информационную систему,
                предназначенную для когнитивной тренировки пользователей. Проект ориентирован
                на развитие памяти, внимания, мышления и способности к более осмысленному
                восприятию информации.
            </p>
            <p>
                Актуальность проекта связана с ростом цифровой нагрузки на человека:
                быстрый контент, информационный шум, фрагментарное восприятие и перегрузка
                внимания постепенно снижают способность концентрироваться и анализировать.
            </p>
        </div>

        <div class="landing-image-block">
            <img src="assets/images/project-about.jpg" alt="О проекте">
        </div>
    </div>
</section>

<!-- ---------- Секция «Востребованность и польза» ---------- -->
<section class="landing-section alt-section">
    <div class="landing-grid two-columns reversed">
        <div class="landing-image-block">
            <img src="assets/images/project-benefits.jpg" alt="Польза проекта">
        </div>

        <div class="card landing-card">
            <h2>Востребованность и польза</h2>
            <p>
                Проект ориентирован на пользователей, которым важно восстановить
                способность к концентрации, повысить качество усвоения информации
                и получить инструмент для систематической тренировки когнитивных навыков.
            </p>
            <ul class="custom-list">
                <li>развитие способности к запоминанию;</li>
                <li>улучшение устойчивости внимания;</li>
                <li>тренировка логических и ассоциативных связей;</li>
                <li>формирование более осознанного подхода к обучению;</li>
                <li>создание мотивации через прогресс и игровую механику.</li>
            </ul>
        </div>
    </div>
</section>

<!-- ---------- Секция «Цели проекта» ---------- -->
<section class="landing-section">
    <div class="section-heading">
        <h2>Цели проекта</h2>
        <p>Платформа создаётся как практический инструмент, а не просто набор теоретических материалов.</p>
    </div>

    <div class="features-grid">
        <div class="card feature-card">
            <div class="feature-number">01</div>
            <h3>Развитие памяти</h3>
            <p>Пользователь осваивает техники запоминания через ассоциации, образы и практические упражнения.</p>
        </div>

        <div class="card feature-card">
            <div class="feature-number">02</div>
            <h3>Развитие внимания</h3>
            <p>Система помогает тренировать концентрацию, устойчивость фокуса и способность удерживать задачу.</p>
        </div>

        <div class="card feature-card">
            <div class="feature-number">03</div>
            <h3>Развитие мышления</h3>
            <p>Проект формирует навыки логического рассуждения, структурирования информации и анализа.</p>
        </div>
    </div>
</section>

<!-- ---------- Секция «Структура проекта» ---------- -->
<section class="landing-section alt-section">
    <div class="section-heading">
        <h2>Структура проекта</h2>
        <p>Платформа строится вокруг трёх ключевых направлений когнитивной тренировки.</p>
    </div>

    <div class="modules-overview">
        <div class="card module-overview-card">
            <h3>Память</h3>
            <p>
                Пользователь тренирует запоминание слов, понятий и образов через ассоциации,
                повторение и визуальные опоры.
            </p>
            <p><strong>Ожидаемый результат:</strong> улучшение способности удерживать и воспроизводить информацию.</p>
        </div>

        <div class="card module-overview-card">
            <h3>Внимание</h3>
            <p>
                Пользователь учится удерживать фокус, выделять главное и лучше управлять
                своим вниманием в условиях перегрузки.
            </p>
            <p><strong>Ожидаемый результат:</strong> повышение концентрации и снижение хаотичности восприятия.</p>
        </div>

        <div class="card module-overview-card">
            <h3>Мышление и логика</h3>
            <p>
                Пользователь развивает способность находить связи, анализировать,
                строить последовательности и рассуждать более структурно.
            </p>
            <p><strong>Ожидаемый результат:</strong> более ясное и последовательное мышление.</p>
        </div>
    </div>
</section>

<!-- ---------- Призыв к действию ---------- -->
<section class="landing-section cta-section">
    <div class="card cta-card">
        <h2>Начните тренировку уже сейчас</h2>
        <p>
            Перейдите к доступным модулям, зарегистрируйтесь в системе и начните
            прохождение первого практического блока.
        </p>
        <div class="cta-actions">
            <a class="button" href="courses.php">Перейти к курсам</a>
            <?php if (!isAuthenticated()): ?>
                <a class="button button-secondary" href="register.php">Зарегистрироваться</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ---------- JavaScript карусели ---------- -->
<script>
(function() {
    const slides = document.querySelectorAll('#hero-slider .slide');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    let currentSlide = 0;              // индекс текущего слайда
    let autoTimer = null;              // ID таймера автопереключения
    const intervalTime = 5000;         // интервал автоматического переключения (мс)

    /**
     * Показывает слайд с заданным индексом.
     * Зацикливает индекс через остаток от деления.
     */
    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
    }

    /** Следующий слайд */
    function nextSlide() {
        showSlide(currentSlide + 1);
    }

    /** Предыдущий слайд */
    function prevSlide() {
        showSlide(currentSlide - 1);
    }

    /**
     * Сбрасывает таймер авто‑переключения и запускает его заново.
     * Гарантирует, что после ручного листания пройдёт полный интервал.
     */
    function resetAutoPlay() {
        clearTimeout(autoTimer);
        autoTimer = setTimeout(() => {
            nextSlide();
            resetAutoPlay();
        }, intervalTime);
    }

    // Обработчики кнопок: переключают слайд и сбрасывают таймер
    prevBtn.addEventListener('click', () => {
        prevSlide();
        resetAutoPlay();
    });

    nextBtn.addEventListener('click', () => {
        nextSlide();
        resetAutoPlay();
    });

    // Остановка автопереключения при наведении мыши на слайдер
    const slider = document.getElementById('hero-slider');
    slider.addEventListener('mouseenter', () => {
        clearTimeout(autoTimer);
    });
    slider.addEventListener('mouseleave', () => {
        resetAutoPlay();
    });

    // Первый запуск таймера
    resetAutoPlay();
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>