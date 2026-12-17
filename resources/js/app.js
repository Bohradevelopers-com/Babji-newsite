const WISHLIST_KEY = 'babji_wishlist';

function readWishlist() {
    try {
        return JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]');
    } catch (e) {
        return [];
    }
}

function writeWishlist(items) {
    localStorage.setItem(WISHLIST_KEY, JSON.stringify(items));
    window.dispatchEvent(new Event('babji-wishlist-changed'));
}

function isWishlisted(id) {
    return readWishlist().some((row) => String(row.id) === String(id));
}

function toggleWishlistItem(item) {
    const items = readWishlist();
    const index = items.findIndex((row) => String(row.id) === String(item.id));
    if (index >= 0) {
        items.splice(index, 1);
    } else {
        items.push(item);
    }
    writeWishlist(items);
    return index < 0;
}

function syncWishlistButton(button) {
    const saved = isWishlisted(button.dataset.wishlistToggle);
    button.classList.toggle('text-brand-600', saved);
    button.classList.toggle('border-brand-600', saved);
    button.setAttribute('aria-pressed', saved ? 'true' : 'false');

    const label = button.querySelector('[data-wishlist-label]');
    if (label) {
        label.textContent = saved ? 'Saved' : 'Save';
    }

    const icon = button.querySelector('[data-wishlist-icon]');
    if (icon) {
        icon.classList.toggle('fa-solid', saved);
        icon.classList.toggle('fa-regular', !saved);
    }
}

function syncAllWishlistButtons() {
    document.querySelectorAll('[data-wishlist-toggle]').forEach(syncWishlistButton);
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-wishlist-toggle]');
    if (!button) {
        return;
    }
    event.preventDefault();
    toggleWishlistItem({
        id: button.dataset.wishlistToggle,
        sku: button.dataset.wishlistSku,
        name: button.dataset.wishlistName,
        image: button.dataset.wishlistImage || null,
        url: button.dataset.wishlistUrl,
    });
    syncWishlistButton(button);
});

document.addEventListener('DOMContentLoaded', syncAllWishlistButtons);
window.addEventListener('babji-wishlist-changed', syncAllWishlistButtons);
window.addEventListener('storage', (event) => {
    if (event.key === WISHLIST_KEY) {
        syncAllWishlistButtons();
    }
});
