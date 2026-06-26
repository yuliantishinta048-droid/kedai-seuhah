/**
 * Admin Panel JavaScript logic for Kedai Seuhah
 * Handles Kanban board polling, real-time audio notifications, state updates, and QR rendering.
 */

document.addEventListener('DOMContentLoaded', () => {
    const isDashboard = document.getElementById('col-menunggu') !== null;
    const isTablesPage = document.querySelector('.qr-grid') !== null;
    
    // Global state for tracked order IDs to detect new arrivals
    let knownOrderIds = new Set();
    let initialLoad = true;

    // Helper: format Rupiah currency in JS
    const formatRupiah = (number) => {
        return 'Rp ' + Math.round(number).toLocaleString('id-ID');
    };

    // Helper: play clean synthetic chime when new order arrives (Web Audio API)
    const playNewOrderChime = () => {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            
            const ctx = new AudioContext();
            
            // Chime tone 1 (E5)
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(659.25, ctx.currentTime); // E5
            gain1.gain.setValueAtTime(0.08, ctx.currentTime);
            gain1.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start();
            osc1.stop(ctx.currentTime + 0.3);
            
            // Chime tone 2 (A5) delayed slightly
            setTimeout(() => {
                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(880.00, ctx.currentTime); // A5
                gain2.gain.setValueAtTime(0.08, ctx.currentTime);
                gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start();
                osc2.stop(ctx.currentTime + 0.4);
            }, 120);
            
        } catch(e) {
            console.log("Audio notification blocked by browser autoplay policy.", e);
        }
    };

    // --- DASHBOARD REALTIME POLLING ---
    if (isDashboard) {
        const fetchOrders = () => {
            fetch('../api/get_orders.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        updateStats(data.stats);
                        renderKanbanColumns(data.orders);
                    }
                })
                .catch(err => console.error("Error fetching orders:", err));
        };

        // Update stats summary cards
        const updateStats = (stats) => {
            document.getElementById('stat-today-revenue').textContent = stats.today_revenue_formatted;
            document.getElementById('stat-month-revenue').textContent = stats.month_revenue_formatted;
            document.getElementById('stat-active-orders').textContent = stats.active_orders;
            document.getElementById('stat-occupied-tables').textContent = stats.occupied_tables;
        };

        // Render cards inside columns
        const renderKanbanColumns = (groupedOrders) => {
            const columns = {
                'Menunggu': {
                    container: document.getElementById('orders-menunggu'),
                    count: document.getElementById('count-menunggu')
                },
                'Diproses': {
                    container: document.getElementById('orders-diproses'),
                    count: document.getElementById('count-diproses')
                },
                'Siap Diambil': {
                    container: document.getElementById('orders-siap'),
                    count: document.getElementById('count-siap')
                },
                'Selesai': {
                    container: document.getElementById('orders-selesai'),
                    count: document.getElementById('count-selesai')
                }
            };

            let newlyDiscoveredOrder = false;

            Object.keys(columns).forEach(status => {
                const col = columns[status];
                const list = groupedOrders[status] || [];
                col.count.textContent = list.length;
                
                // Keep scroll position if possible, but rebuild list
                col.container.innerHTML = '';
                
                if (list.length === 0) {
                    col.container.innerHTML = `
                        <div style="text-align: center; color: var(--admin-text-secondary); font-size: 0.8rem; padding: 2rem 0; border: 1px dashed var(--admin-border); border-radius: 8px;">
                            Tidak ada pesanan
                        </div>
                    `;
                    return;
                }

                list.forEach(order => {
                    // Check if this is a new order
                    if (!knownOrderIds.has(order.id)) {
                        knownOrderIds.add(order.id);
                        if (!initialLoad) {
                            newlyDiscoveredOrder = true;
                        }
                    }

                    // Render order items list html
                    let itemsHtml = '';
                    order.items.forEach(item => {
                        itemsHtml += `<li><strong>${item.quantity}x</strong> ${item.name}`;
                        if (item.notes) {
                            itemsHtml += ` <br><em style="color: var(--accent-yellow); font-size:0.75rem;">(${item.notes})</em>`;
                        }
                        itemsHtml += `</li>`;
                    });

                    // Build Card actions
                    let actionButtons = '';
                    if (status === 'Menunggu') {
                        actionButtons += `<button class="action-btn btn-cook" data-id="${order.id}">🍳 Masak</button>`;
                    } else if (status === 'Diproses') {
                        actionButtons += `<button class="action-btn btn-ready" data-id="${order.id}">🔔 Siap Diambil</button>`;
                    } else if (status === 'Siap Diambil') {
                        actionButtons += `<button class="action-btn btn-done" data-id="${order.id}">✅ Selesaikan</button>`;
                    }

                    // Payment action if pending
                    let paymentAction = '';
                    if (order.payment_status === 'Pending') {
                        paymentAction = `<button class="action-btn btn-pay" data-id="${order.id}">💳 Bayar</button>`;
                    }

                    const card = document.createElement('div');
                    card.className = 'order-card';
                    card.innerHTML = `
                        <div class="order-card-header">
                            <span class="order-id">#${order.order_number}</span>
                            <span class="order-time">${order.time_ago}</span>
                        </div>
                        <div>
                            <div class="order-customer">
                                ${order.customer_name} 
                                <span class="order-table-num">Meja ${order.table_number || '-'}</span>
                            </div>
                        </div>
                        <ul class="order-items-list">
                            ${itemsHtml}
                        </ul>
                        ${order.notes ? `<div class="order-note"><strong>Ket:</strong> ${order.notes}</div>` : ''}
                        
                        <div class="order-payment-info">
                            <span>Metode: ${order.payment_method}</span>
                            <span class="payment-badge ${order.payment_status.toLowerCase()}">${order.payment_status}</span>
                        </div>
                        
                        <div class="order-actions">
                            ${actionButtons}
                            ${paymentAction}
                        </div>
                    `;

                    col.container.appendChild(card);
                });
            });

            // Play notification chime on new order
            if (newlyDiscoveredOrder && !initialLoad) {
                playNewOrderChime();
            }
            
            initialLoad = false;

            // Bind click handlers to actions
            bindCardActions();
        };

        // Bind update functions to dynamic buttons
        const bindCardActions = () => {
            // Cooking action
            document.querySelectorAll('.btn-cook').forEach(btn => {
                btn.addEventListener('click', () => updateStatus(btn.dataset.id, 'Diproses', null));
            });

            // Ready action
            document.querySelectorAll('.btn-ready').forEach(btn => {
                btn.addEventListener('click', () => updateStatus(btn.dataset.id, 'Siap Diambil', null));
            });

            // Completed / Serve action
            document.querySelectorAll('.btn-done').forEach(btn => {
                btn.addEventListener('click', () => updateStatus(btn.dataset.id, 'Selesai', null));
            });

            // Pay action
            document.querySelectorAll('.btn-pay').forEach(btn => {
                btn.addEventListener('click', () => updateStatus(btn.dataset.id, null, 'Success'));
            });
        };

        // Send updates to API
        const updateStatus = (orderId, status, paymentStatus) => {
            const payload = { order_id: parseInt(orderId) };
            if (status) payload.status = status;
            if (paymentStatus) payload.payment_status = paymentStatus;

            fetch('../api/update_order_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Instantly trigger polling
                    fetchOrders();
                } else {
                    alert(data.message || "Gagal mengubah status.");
                }
            })
            .catch(err => console.error("Error updating status:", err));
        };

        // Start long-polling every 5 seconds
        fetchOrders();
        setInterval(fetchOrders, 5000);
    }

    // --- QR CODE GENERATOR (TABLES PAGE) ---
    if (isTablesPage) {
        const qrContainers = document.querySelectorAll('.qr-render-area');
        
        qrContainers.forEach(container => {
            const tableNum = container.dataset.table;
            
            // Build the URL mapping directly.
            // Dynamically resolve protocol and host name (supporting localhost or network IP)
            const protocol = window.location.protocol;
            const host = window.location.host;
            // Target folder path
            const pathParts = window.location.pathname.split('/');
            // Get root project name (second element usually, e.g. /kedai-seuhah/)
            const projectRoot = pathParts[1];
            
            const qrText = `${protocol}//${host}/${projectRoot}/index.php?table=${tableNum}`;
            
            // Render the QR code using qrcode.min.js
            try {
                new QRCode(container, {
                    text: qrText,
                    width: 140,
                    height: 140,
                    colorDark : "#000000",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
                
                // Add a small hover link for testing convenience
                const testLink = document.createElement('a');
                testLink.href = qrText;
                testLink.target = '_blank';
                testLink.style.fontSize = '0.75rem';
                testLink.style.color = 'var(--admin-primary)';
                testLink.style.marginTop = '4px';
                testLink.style.display = 'block';
                testLink.textContent = 'Buka Link &rarr;';
                container.after(testLink);
                
            } catch (e) {
                console.error("QR Code rendering failed for table:", tableNum, e);
                container.innerHTML = `<span style="color:red; font-size:0.8rem">Gagal memuat QR Code</span>`;
            }
        });

        // Printable button binding
        const printBtn = document.getElementById('print-qrcodes-btn');
        if (printBtn) {
            printBtn.addEventListener('click', () => {
                window.print();
            });
        }
    }
});
