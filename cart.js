/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 5 (Mickellen Rengga anak James Jamit - 104966) - Shopping Cart and Store Rules
 * File         : cart.js
 * Purpose      : Dynamic cart table rendering, quantity/remove handlers, and live total recalculation
 * ================================================================================ */

// cart.js
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const cartBody = document.getElementById('cart-body');
    const alertBox = document.getElementById('cart-alert');
    const checkoutBtn = document.getElementById('checkout-btn');
    const stateSelect = document.getElementById('shipping-state');
    const promoInput = document.getElementById('promo-code');
    const applyPromoBtn = document.getElementById('apply-promo-btn');

    function showAlert(msg, isError = true) {
        if (!msg) {
            alertBox.style.display = 'none';
            return;
        }
        alertBox.textContent = msg;
        alertBox.style.color = isError ? '#b00020' : '#1b5e20';
        alertBox.style.display = 'block';
    }

    async function sendCartRequest(payload) {
        try {
            const response = await fetch('cart_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    ...payload,
                    state_id: parseInt(stateSelect.value, 10),
                    promo_code: promoInput.value.trim()
                })
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                showAlert(data.message || 'Unable to update cart.', true);
                return;
            }

            renderCart(data.items, data.summary);
        } catch (err) {
            showAlert('Network error while updating cart. Please try again.', true);
        }
    }

    function renderCart(items, summary) {
        cartBody.innerHTML = '';

        if (items.length === 0) {
            cartBody.innerHTML = '<tr><td colspan="6">Your MupokBeli cart is empty.</td></tr>';
        } else {
            items.forEach(item => {
                const itemCap = Number(item.price) > 200.00 ? 2 : 5;
                const maxQty = Math.min(item.stock, itemCap);
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${escapeHtml(item.product_name)} <small>(Stock: ${item.stock})</small></td>
                    <td>${escapeHtml(item.category_name)}</td>
                    <td>${Number(item.price).toFixed(2)}</td>
                    <td>
                        <input type="number" class="qty-input" data-id="${item.product_id}"
                               value="${item.quantity}" min="1" max="${maxQty}" step="1">
                    </td>
                    <td>${Number(item.line_total).toFixed(2)}</td>
                    <td>
                        <button type="button" class="remove-btn" data-id="${item.product_id}">Remove</button>
                    </td>
                `;
                cartBody.appendChild(tr);
            });
        }

        document.getElementById('subtotal-val').textContent = summary.subtotal.toFixed(2);
        document.getElementById('bundle-val').textContent = summary.bundle_discount.toFixed(2);
        document.getElementById('promo-val').textContent = summary.promo_discount.toFixed(2);
        document.getElementById('shipping-val').textContent = summary.shipping_fee.toFixed(2);
        document.getElementById('grand-total-val').textContent = summary.grand_total.toFixed(2);

        const rulesList = document.getElementById('applied-rules-list');
        rulesList.innerHTML = '';
        summary.applied_rules.forEach(rule => {
            const li = document.createElement('li');
            li.textContent = rule;
            rulesList.appendChild(li);
        });

        if (summary.errors.length > 0) {
            showAlert(summary.errors.join(' | '), true);
        } else {
            showAlert('');
        }
        checkoutBtn.disabled = !summary.can_checkout;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    cartBody.addEventListener('change', (e) => {
        if (e.target.classList.contains('qty-input')) {
            sendCartRequest({
                action: 'update',
                product_id: parseInt(e.target.dataset.id, 10),
                quantity: parseInt(e.target.value, 10)
            });
        }
    });

    cartBody.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-btn')) {
            sendCartRequest({
                action: 'remove',
                product_id: parseInt(e.target.dataset.id, 10)
            });
        }
    });

    stateSelect.addEventListener('change', () => sendCartRequest({ action: 'recalculate' }));
    applyPromoBtn.addEventListener('click', () => sendCartRequest({ action: 'recalculate' }));

    sendCartRequest({ action: 'recalculate' });
});