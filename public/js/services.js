// Cennik na stronie głównej: karty <details name="services"> przeglądarka sama przełącza tak, że otwarta jest najwyżej jedna.
// Ten skrypt pilnuje, żeby zawsze jedna była otwarta: kliknięcie (albo Enter i spacja) w nagłówek otwartej karty niczego nie zamyka.
// Bez JavaScriptu karty działają dalej, tylko da się zwinąć wszystkie.

const serviceCards = document.querySelectorAll('.service');

function keepCardOpen(event) {
    if (event.currentTarget.parentElement.open) {
        event.preventDefault();
    }
}

serviceCards.forEach((card) => {
    card.querySelector('.service__name').addEventListener('click', keepCardOpen);
});
