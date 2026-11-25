function toggleFaq(cardElement) {
    const currentItem = cardElement.closest('.faq-item');
    if (!currentItem) return;

    const isAlreadyActive = currentItem.classList.contains('active');

    document.querySelectorAll('.faq-item').forEach((item) => {
        item.classList.remove('active');
    });

    if (!isAlreadyActive) {
        currentItem.classList.add('active');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('faqSearch');
    const categoryButtons = document.querySelectorAll('.cat-btn');
    const faqItems = document.querySelectorAll('.faq-item');
    const emptyMessage = document.getElementById('faqEmpty');

    let activeCategory = 'all';

    function filterFaqs() {
        const keyword = searchInput ? searchInput.value.toLowerCase().trim() : '';
        let visibleCount = 0;

        faqItems.forEach((item) => {
            const itemCategory = item.getAttribute('data-category') || '';
            const textContent = item.innerText.toLowerCase();

            const matchesCategory = activeCategory === 'all' || itemCategory === activeCategory;
            const matchesKeyword = keyword === '' || textContent.includes(keyword);

            if (matchesCategory && matchesKeyword) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        if (emptyMessage) {
            emptyMessage.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    categoryButtons.forEach((button) => {
        button.addEventListener('click', function () {
            categoryButtons.forEach((btn) => btn.classList.remove('active'));
            this.classList.add('active');
            activeCategory = this.getAttribute('data-category') || 'all';
            filterFaqs();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterFaqs);
    }

    // Terapkan kata kunci dari halaman hasil pencarian global (?q=...)
    filterFaqs();
});