/**
 * Main JS for Kedai Seuhah Buyer Interface
 * Handles cart, search, category filters, dark mode, and checkout flow.
 */

document.addEventListener('DOMContentLoaded', () => {
    // State management
    let cart = JSON.parse(localStorage.getItem('ks_cart')) || [];
    let activeCategory = 'all';
    let searchQuery = '';

    // Elements
    const body = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle');
    const cartTriggerBtn = document.getElementById('cart-trigger');
    const closeCartBtn = document.getElementById('close-cart');
    const cartDrawer = document.getElementById('cart-drawer');
    const cartBackdrop = document.getElementById('cart-backdrop');
    const cartCountBadge = document.querySelector('.cart-count');
    const cartItemsContainer = document.getElementById('cart-items');
    const cartTotalPriceEl = document.getElementById('cart-total');
    const cartFooter = document.getElementById('cart-drawer-footer');
    const checkoutSubmitBtn = document.getElementById('checkout-submit');
    const searchInput = document.getElementById('menu-search');
    const categoryTabs = document.querySelectorAll('.category-tab');
    const menuCards = document.querySelectorAll('.menu-card');
    const spinner = document.getElementById('loading-spinner');
    
    // Checkout Modal Elements
    const checkoutModal = document.getElementById('checkout-modal');
    const closeModalBtn = document.getElementById('close-checkout-modal');
    const cancelCheckoutBtn = document.getElementById('cancel-checkout');
    const checkoutForm = document.getElementById('checkout-form');
    
    // QRIS Modal Elements
    const qrisModal = document.getElementById('qris-modal');
    const qrisAmountEl = document.getElementById('qris-total-amount');
    const qrisConfirmBtn = document.getElementById('qris-confirm-payment');
    const closeQrisModalBtn = document.getElementById('close-qris-modal');

    // Parse URL parameter for table number
    const urlParams = new URLSearchParams(window.location.search);
    const tableParam = urlParams.get('table');
    const tableInput = document.getElementById('table_number');
    
    if (tableParam && tableInput) {
        tableInput.value = tableParam;
        // Optional: read-only if table is scanned via QR Code
        tableInput.setAttribute('readonly', true);
        tableInput.style.backgroundColor = 'rgba(var(--primary-rgb), 0.05)';
        tableInput.style.borderColor = 'var(--primary)';
    }

    // --- THEME MANAGEMENT ---
    const currentTheme = localStorage.getItem('theme') || 'light';
    if (currentTheme === 'dark') {
        body.classList.add('dark-theme');
        if (themeToggleBtn) themeToggleBtn.innerHTML = '☀️';
    } else {
        body.classList.remove('dark-theme');
        if (themeToggleBtn) themeToggleBtn.innerHTML = '🌙';
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            body.classList.toggle('dark-theme');
            const theme = body.classList.contains('dark-theme') ? 'dark' : 'light';
            localStorage.setItem('theme', theme);
            themeToggleBtn.innerHTML = theme === 'dark' ? '☀️' : '🌙';
            showToast(theme === 'dark' ? 'Dark Mode Aktif!' : 'Light Mode Aktif!', 'success');
        });
    }

    // --- DRAWER ACTIONS ---
    const openCart = () => {
        cartDrawer.classList.add('open');
        cartBackdrop.classList.add('open');
        renderCart();
    };

    const closeCart = () => {
        cartDrawer.classList.remove('open');
        cartBackdrop.classList.remove('open');
    };

    if (cartTriggerBtn) cartTriggerBtn.addEventListener('click', openCart);
    if (closeCartBtn) closeCartBtn.addEventListener('click', closeCart);
    if (cartBackdrop) cartBackdrop.addEventListener('click', closeCart);

    // --- TOAST NOTIFICATIONS ---
    window.showToast = (message, type = 'success') => {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        let icon = 'ℹ️';
        if (type === 'success') icon = '✅';
        if (type === 'error') icon = '❌';

        toast.innerHTML = `<span>${icon}</span> <div>${message}</div>`;
        container.appendChild(toast);

        // Animate in
        setTimeout(() => toast.classList.add('show'), 50);

        // Remove after 3 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };

    // --- LOADING LOADER ---
    const toggleLoader = (show) => {
        if (show) {
            spinner.classList.add('show');
        } else {
            spinner.classList.remove('show');
        }
    };

    // --- CART LOGIC ---
    const updateCartBadge = () => {
        if (!cartCountBadge) return;
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartCountBadge.textContent = totalItems;
        if (totalItems > 0) {
            cartCountBadge.classList.remove('hidden');
        } else {
            cartCountBadge.classList.add('hidden');
        }
    };

    const saveCart = () => {
        localStorage.setItem('ks_cart', JSON.stringify(cart));
        updateCartBadge();
    };

    // Add to cart click
    const addButtons = document.querySelectorAll('.add-to-cart-btn');
    addButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const card = e.target.closest('.menu-card');
            if (card.classList.contains('unavailable')) {
                showToast('Maaf, menu sedang habis!', 'error');
                return;
            }

            const menuId = card.dataset.id;
            const name = card.dataset.name;
            const price = parseFloat(card.dataset.price);
            const image = card.dataset.image;

            const existingItem = cart.find(item => item.id === menuId);

            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    id: menuId,
                    name: name,
                    price: price,
                    image: image,
                    quantity: 1,
                    notes: ''
                });
            }

            saveCart();
            showToast(`${name} dimasukkan ke keranjang`, 'success');
            
            // Subtle pop animation on cart icon
            if (cartTriggerBtn) {
                cartTriggerBtn.style.transform = 'scale(1.2)';
                setTimeout(() => cartTriggerBtn.style.transform = '', 200);
            }
        });
    });

    const formatCurrency = (amount) => {
        return 'Rp ' + amount.toLocaleString('id-ID');
    };

    const renderCart = () => {
        if (cart.length === 0) {
            cartItemsContainer.innerHTML = `
                <div class="empty-cart-state">
                    <svg width="64" height="64" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"></path>
                    </svg>
                    <p>Keranjang kamu masih kosong.</p>
                </div>
            `;
            cartTotalPriceEl.textContent = formatCurrency(0);
            if (cartFooter) cartFooter.classList.add('hidden');
            return;
        }

        if (cartFooter) cartFooter.classList.remove('hidden');
        cartItemsContainer.innerHTML = '';
        
        let total = 0;

        cart.forEach((item, index) => {
            const itemTotal = item.price * item.quantity;
            total += itemTotal;

            const itemEl = document.createElement('div');
            itemEl.className = 'cart-item';
            itemEl.innerHTML = `
                <img src="${item.image}" alt="${item.name}" class="cart-item-image">
                <div class="cart-item-details">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-price">${formatCurrency(item.price)}</div>
                    <div class="cart-item-action">
                        <div class="quantity-control">
                            <button class="qty-btn minus-qty" data-index="${index}">-</button>
                            <span class="qty-val">${item.quantity}</span>
                            <button class="qty-btn plus-qty" data-index="${index}">+</button>
                        </div>
                        <button class="remove-item-btn" data-index="${index}">Hapus</button>
                    </div>
                    <input type="text" class="cart-item-notes" placeholder="Catatan (pedas, dll)..." value="${item.notes}" data-index="${index}">
                </div>
            `;

            cartItemsContainer.appendChild(itemEl);
        });

        cartTotalPriceEl.textContent = formatCurrency(total);

        // Bind events
        document.querySelectorAll('.minus-qty').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const idx = parseInt(e.target.dataset.index);
                if (cart[idx].quantity > 1) {
                    cart[idx].quantity -= 1;
                } else {
                    cart.splice(idx, 1);
                }
                saveCart();
                renderCart();
            });
        });

        document.querySelectorAll('.plus-qty').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const idx = parseInt(e.target.dataset.index);
                cart[idx].quantity += 1;
                saveCart();
                renderCart();
            });
        });

        document.querySelectorAll('.remove-item-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const idx = parseInt(e.target.dataset.index);
                const name = cart[idx].name;
                cart.splice(idx, 1);
                saveCart();
                renderCart();
                showToast(`${name} dihapus dari keranjang`, 'error');
            });
        });

        document.querySelectorAll('.cart-item-notes').forEach(input => {
            input.addEventListener('change', (e) => {
                const idx = parseInt(e.target.dataset.index);
                cart[idx].notes = e.target.value;
                saveCart();
            });
        });
    };

    // Initialize Badge
    updateCartBadge();

    // --- SEARCH & FILTER ---
    const filterMenus = () => {
        let countVisible = 0;
        menuCards.forEach(card => {
            const category = card.dataset.category;
            const name = card.dataset.name.toLowerCase();
            const desc = card.dataset.description.toLowerCase();
            
            const matchCategory = (activeCategory === 'all' || category === activeCategory);
            const matchSearch = (name.includes(searchQuery) || desc.includes(searchQuery));

            if (matchCategory && matchSearch) {
                card.style.display = '';
                countVisible++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Handle no results
        const noResultsEl = document.getElementById('no-results');
        if (countVisible === 0) {
            if (!noResultsEl) {
                const newNoResults = document.createElement('div');
                newNoResults.id = 'no-results';
                newNoResults.className = 'text-center mt-2 p-2';
                newNoResults.style.color = 'var(--text-secondary)';
                newNoResults.innerHTML = 'Menu tidak ditemukan. Silakan cari menu lain.';
                document.querySelector('.menu-grid').after(newNoResults);
            }
        } else {
            if (noResultsEl) noResultsEl.remove();
        }
    };

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            searchQuery = e.target.value.toLowerCase().trim();
            filterMenus();
        });
    }

    categoryTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            categoryTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            activeCategory = tab.dataset.category;
            filterMenus();
        });
    });

    // --- CHECKOUT PROCESS ---
    const openCheckoutModal = () => {
        if (cart.length === 0) return;
        closeCart();
        checkoutModal.classList.add('open');
    };

    const closeCheckoutModal = () => {
        checkoutModal.classList.remove('open');
    };

    if (checkoutSubmitBtn) checkoutSubmitBtn.addEventListener('click', openCheckoutModal);
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeCheckoutModal);
    if (cancelCheckoutBtn) cancelCheckoutBtn.addEventListener('click', closeCheckoutModal);

    // Form Submission
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            // Client-side validations
            const customerName = document.getElementById('customer_name').value.trim();
            const tableNumber = document.getElementById('table_number').value.trim();
            const paymentMethod = document.getElementById('payment_method').value;
            const orderNotes = document.getElementById('order_notes').value.trim();

            if (!customerName) {
                showToast('Nama pelanggan wajib diisi!', 'error');
                return;
            }
            if (!tableNumber) {
                showToast('Nomor meja wajib dipilih/diisi!', 'error');
                return;
            }

            const cartTotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

            if (paymentMethod === 'QRIS') {
                // Open QRIS payment gateway mockup
                qrisAmountEl.textContent = formatCurrency(cartTotal);
                checkoutModal.classList.remove('open');
                qrisModal.classList.add('open');
            } else {
                // Direct Cash check out
                submitOrderToServer({
                    customer_name: customerName,
                    table_number: tableNumber,
                    payment_method: paymentMethod,
                    order_notes: orderNotes,
                    items: cart
                });
            }
        });
    }

    if (closeQrisModalBtn) {
        closeQrisModalBtn.addEventListener('click', () => {
            qrisModal.classList.remove('open');
            checkoutModal.classList.add('open'); // back to info form
        });
    }

    if (qrisConfirmBtn) {
        qrisConfirmBtn.addEventListener('click', () => {
            const customerName = document.getElementById('customer_name').value.trim();
            const tableNumber = document.getElementById('table_number').value.trim();
            const paymentMethod = 'QRIS';
            const orderNotes = document.getElementById('order_notes').value.trim();

            qrisModal.classList.remove('open');
            
            submitOrderToServer({
                customer_name: customerName,
                table_number: tableNumber,
                payment_method: paymentMethod,
                order_notes: orderNotes,
                items: cart
            });
        });
    }

    // Submit payload to API
    function submitOrderToServer(payload) {
        toggleLoader(true);

        fetch('api/place_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(response => response.json())
        .then(data => {
            toggleLoader(false);
            if (data.success) {
                // Clear local cart
                cart = [];
                saveCart();
                
                showToast('Pesanan berhasil dibuat!', 'success');
                
                // Redirect to status page
                setTimeout(() => {
                    window.location.href = `order_status.php?order=${data.order_number}`;
                }, 1000);
            } else {
                showToast(data.message || 'Gagal membuat pesanan.', 'error');
            }
        })
        .catch(error => {
            toggleLoader(false);
            console.error('Error submitting order:', error);
            showToast('Kesalahan jaringan, coba lagi.', 'error');
        });
    }
});
