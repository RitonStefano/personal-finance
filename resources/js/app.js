const menuToggle = document.querySelector('#menuToggle');
const sidebar = document.querySelector('#sidebar');
menuToggle?.addEventListener('click', () => sidebar?.classList.toggle('open'));
document.addEventListener('click', (event) => {
    if (sidebar?.classList.contains('open') && !sidebar.contains(event.target) && !menuToggle?.contains(event.target)) sidebar.classList.remove('open');
});

document.querySelectorAll('.alert-close').forEach((button) => button.addEventListener('click', () => button.closest('.alert')?.remove()));

const transactionType = document.querySelectorAll('input[name="type"]');
const categorySelect = document.querySelector('#categorySelect');
const updateCategories = () => {
    if (!categorySelect) return;
    const type = document.querySelector('input[name="type"]:checked')?.value;
    for (const option of categorySelect.options) {
        if (!option.value) continue;
        option.hidden = option.dataset.type !== type;
        if (option.selected && option.hidden) categorySelect.value = '';
    }
};
transactionType.forEach((radio) => radio.addEventListener('change', updateCategories));
updateCategories();
