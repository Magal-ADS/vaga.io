import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('eventCatalog', () => ({
    search: '',
    category: '',
    normalize(value) {
        return String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    },
    matches(title, category) {
        return (!this.category || category === this.category)
            && this.normalize(title).includes(this.normalize(this.search));
    },
    get matchingCount() {
        return [...document.querySelectorAll('.event-card[data-title]')]
            .filter((card) => this.matches(card.dataset.title, card.dataset.category)).length;
    },
}));

Alpine.start();
