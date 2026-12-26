// Arkusz zmiany statusu na telefonie (board.html.php): przeciąganie za palcem.
// W dół arkusz idzie 1:1 i po wyraźnym przesunięciu albo szybkim ruchu się zamyka;
// w górę stawia opór i po puszczeniu wraca sprężyną na miejsce.
// Otwieranie i zamykanie obsługuje CSS (:target), więc bez tego skryptu arkusz nadal działa.
(function () {
    'use strict';

    const DRAG_THRESHOLD = 10;      // px ruchu, zanim dotyk zostanie uznany za przeciąganie
    const RUBBER_BAND = 0.55;       // opór przy ciągnięciu w górę, ponad miejsce arkusza
    const DISMISS_RATIO = 0.5;      // zamknięcie, gdy arkusz z rozpędem zjechałby ponad połowę wysokości
    const DECELERATION = 0.998;     // wygaszanie rozpędu, jak przy przewijaniu
    const SPRING_RESPONSE = 0.3;    // s, sprężyna arkusza (bez stałego czasu trwania)
    const SPRING_DAMPING = 0.8;     // < 1 daje lekkie odbicie po geście z rozpędem
    const VELOCITY_WINDOW = 100;    // ms historii ruchu do wyliczenia prędkości puszczenia
    const MAX_VELOCITY = 1500;      // px/s przekazywane sprężynie, żeby machnięcie nie wyrzuciło arkusza
    const CLOSED_HASH = 'zamknij';  // kotwica bez celu: :target znika, strona nie przewija się na górę

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Opór rośnie wraz z odległością, więc arkusz zwalnia zamiast zatrzymać się nagle.
    function rubberBand(offset, dimension) {
        return (offset * dimension * RUBBER_BAND) / (dimension + RUBBER_BAND * Math.abs(offset));
    }

    // Gdzie zatrzymałby się arkusz puszczony z daną prędkością (px/s).
    function projectedDistance(velocity) {
        return (velocity / 1000) * DECELERATION / (1 - DECELERATION);
    }

    function setOffset(panel, offset) {
        panel.style.transform = offset === 0 ? '' : `translateY(${offset}px)`;
        panel.dataset.offset = String(offset);
    }

    // Prędkość w px/s z ostatnich punktów ruchu.
    function releaseVelocity(samples) {
        const now = samples[samples.length - 1];
        const recent = samples.filter((sample) => now.time - sample.time <= VELOCITY_WINDOW);
        const first = recent[0];
        const elapsed = now.time - first.time;
        return elapsed > 0 ? ((now.offset - first.offset) / elapsed) * 1000 : 0;
    }

    // Zamknięcie z bieżącego położenia: CSS dokańcza zjazd w dół od miejsca, w którym jest arkusz.
    function dismiss(panel) {
        panel.style.transform = '';
        panel.dataset.offset = '0';
        window.location.hash = CLOSED_HASH;
    }

    // Sprężyna od bieżącego położenia do 0, z prędkością przejętą od palca. Zwraca funkcję przerywającą.
    function springToRest(panel, startOffset, startVelocity, onRest) {
        const stiffness = (2 * Math.PI / SPRING_RESPONSE) ** 2;
        const friction = (4 * Math.PI * SPRING_DAMPING) / SPRING_RESPONSE;
        let offset = startOffset;
        let velocity = Math.max(-MAX_VELOCITY, Math.min(MAX_VELOCITY, startVelocity));
        let lastTime = performance.now();
        let frame = 0;

        function step(time) {
            const dt = Math.min((time - lastTime) / 1000, 1 / 30);
            lastTime = time;
            velocity += (-stiffness * offset - friction * velocity) * dt;
            offset += velocity * dt;

            if (Math.abs(offset) < 0.5 && Math.abs(velocity) < 5) {
                setOffset(panel, 0);
                onRest();
                return;
            }

            setOffset(panel, offset);
            frame = requestAnimationFrame(step);
        }

        frame = requestAnimationFrame(step);
        return () => cancelAnimationFrame(frame);
    }

    // Przeciągnięcie nie jest kliknięciem w opcję statusu pod palcem; blokada obejmuje tylko to puszczenie.
    function swallowNextClick(panel) {
        const swallowClick = (click) => click.preventDefault();
        panel.addEventListener('click', swallowClick, { capture: true, once: true });
        setTimeout(() => panel.removeEventListener('click', swallowClick, { capture: true }), 0);
    }

    function enableDrag(panel) {
        let pointerId = null;
        let startY = 0;
        let baseOffset = 0;
        let dragging = false;
        let samples = [];
        let stopSpring = null;

        // Ruch i puszczenie śledzone w całym oknie: szybki ruch myszy może od razu wyjść poza arkusz.
        function track(listen) {
            const method = listen ? 'addEventListener' : 'removeEventListener';
            window[method]('pointermove', move);
            window[method]('pointerup', release);
            window[method]('pointercancel', release);
        }

        panel.addEventListener('pointerdown', (event) => {
            if (!event.isPrimary || event.button !== 0) {
                return;
            }

            // Na niskim ekranie przewijamy formularz, a arkusz zamykamy za uchwyt lub nagłówek.
            const form = event.target.closest('.order__form');
            if (form && form.scrollHeight > form.clientHeight) {
                return;
            }

            // Złapanie arkusza w trakcie powrotu zatrzymuje sprężynę w bieżącym miejscu.
            if (stopSpring) {
                stopSpring();
                stopSpring = null;
            }

            pointerId = event.pointerId;
            startY = event.clientY;
            baseOffset = Number(panel.dataset.offset || 0);
            dragging = false;
            samples = [{ time: event.timeStamp, offset: baseOffset }];
            track(true);
        });

        function move(event) {
            if (event.pointerId !== pointerId) {
                return;
            }

            const distance = event.clientY - startY;

            if (!dragging) {
                if (Math.abs(distance) < DRAG_THRESHOLD) {
                    return;
                }
                dragging = true;
                panel.setPointerCapture(pointerId);
                panel.classList.add('is-dragging');
            }

            const raw = baseOffset + distance;
            const offset = raw > 0 ? raw : rubberBand(raw, panel.offsetHeight);
            setOffset(panel, offset);
            samples.push({ time: event.timeStamp, offset });
        }

        function release(event) {
            if (event.pointerId !== pointerId) {
                return;
            }

            pointerId = null;
            track(false);

            if (!dragging) {
                return;
            }

            dragging = false;
            panel.classList.remove('is-dragging');
            swallowNextClick(panel);

            const offset = Number(panel.dataset.offset || 0);
            const velocity = releaseVelocity(samples);

            if (offset + projectedDistance(velocity) > panel.offsetHeight * DISMISS_RATIO) {
                dismiss(panel);
                return;
            }

            if (reducedMotion.matches) {
                setOffset(panel, 0);
                return;
            }

            stopSpring = springToRest(panel, offset, velocity, () => {
                stopSpring = null;
            });
        }
    }

    document.querySelectorAll('.order-sheet__panel').forEach(enableDrag);
}());
