
document.addEventListener("DOMContentLoaded", () => {
    const cartPage = document.getElementById("cartPage");

    if (!cartPage) return;

    const csrfToken = cartPage.dataset.csrf;
    const cartItems = document.getElementById("cartItems");
    const subtotalElement = document.getElementById("subtotal");
    const cartCountElement = document.getElementById("cartCount");
    const navCartCount = document.getElementById("navCartCount");

    const modal = document.getElementById("confirmModal");
    const modalMessage = document.getElementById("modalMessage");
    const cancelButton = document.getElementById("cancelRemove");
    const confirmButton = document.getElementById("confirmRemove");
    const clearCartButton = document.getElementById("clearCartButton");

    let pendingAction = null;
    let isProcessing = false;

    function formatMoney(amount) {
        return "RM " + Number(amount).toFixed(2);
    }

    async function sendCartRequest(action, itemId = null, quantity = null) {
        if (isProcessing) return null;

        isProcessing = true;

        const formData = new URLSearchParams();
        formData.append("cart_action", action);
        formData.append("csrf_token", csrfToken);

        if (itemId !== null) {
            formData.append("item_id", itemId);
        }

        if (quantity !== null) {
            formData.append("quantity", quantity);
        }

        try {
            const response = await fetch(window.location.href, {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: formData.toString()
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Unable to update cart.");
            }

            return result;

        } catch (error) {
            alert(error.message || "Something went wrong. Please try again.");
            return null;

        } finally {
            isProcessing = false;
        }
    }

    function updateDisplayedTotals() {
        if (!cartItems) return;

        let subtotal = 0;
        let totalQuantity = 0;

        document.querySelectorAll(".cart-item").forEach(item => {
            const price = Number(item.dataset.price);
            const quantityElement = item.querySelector(".quantity-number");

            // Unavailable items do not contribute to the order total.
            if (!quantityElement) return;

            const quantity = Number(quantityElement.textContent);

            subtotal += price * quantity;
            totalQuantity += quantity;

            const itemTotal = item.querySelector(".item-total");

            if (itemTotal) {
                itemTotal.textContent = formatMoney(price * quantity);
            }
        });

        if (subtotalElement) {
            subtotalElement.textContent = formatMoney(subtotal);
        }

        if (cartCountElement) {
            cartCountElement.textContent = totalQuantity;
        }

        if (navCartCount) {
            navCartCount.textContent = totalQuantity;
            navCartCount.style.display = totalQuantity > 0 ? "flex" : "none";
        }
    }

    function openModal(message, action) {
        if (!modal) return;

        pendingAction = action;
        modalMessage.textContent = message;
        modal.hidden = false;
    }

    function closeModal() {
        if (!modal) return;

        modal.hidden = true;
        pendingAction = null;
    }

    async function removeItem(itemId) {
        const result = await sendCartRequest("remove", itemId);

        if (result) {
            // Reload to refresh the cart and empty-cart layout.
            window.location.reload();
        }
    }

    async function updateQuantity(itemId, quantity) {
        const result = await sendCartRequest("update", itemId, quantity);

        if (!result) return;

        const item = document.querySelector(
            `.cart-item[data-item-id="${itemId}"]`
        );

        if (!item) {
            window.location.reload();
            return;
        }

        const quantityElement = item.querySelector(".quantity-number");

        if (quantityElement) {
            quantityElement.textContent = quantity;
        }

        updateDisplayedTotals();
    }

    /*
     * Quantity and remove buttons.
     */
    if (cartItems) {
        cartItems.addEventListener("click", async event => {
            const item = event.target.closest(".cart-item");

            if (!item) return;

            const itemId = item.dataset.itemId;
            const itemName = item.dataset.itemName;
            const quantityElement = item.querySelector(".quantity-number");

            // Remove button.
            if (event.target.closest(".remove-button")) {
                openModal(
                    `Are you sure you want to remove ${itemName} from your cart?`,
                    () => removeItem(itemId)
                );
                return;
            }

            if (!quantityElement || isProcessing) return;

            const currentQuantity = Number(quantityElement.textContent);

            // Minus button.
            if (event.target.closest(".minus-button")) {
                if (currentQuantity <= 1) {
                    openModal(
                        `Remove ${itemName} from your cart?`,
                        () => removeItem(itemId)
                    );
                    return;
                }

                await updateQuantity(itemId, currentQuantity - 1);
                return;
            }

            // Plus button.
            if (event.target.closest(".plus-button")) {
                if (currentQuantity >= 99) {
                    alert("Maximum quantity is 99.");
                    return;
                }

                await updateQuantity(itemId, currentQuantity + 1);
            }
        });
    }

    /*
     * Confirmation popup buttons.
     */
    if (cancelButton) {
        cancelButton.addEventListener("click", closeModal);
    }

    if (confirmButton) {
        confirmButton.addEventListener("click", async () => {
            if (!pendingAction || isProcessing) return;

            const action = pendingAction;

            confirmButton.disabled = true;

            try {
                await action();
            } finally {
                confirmButton.disabled = false;
                closeModal();
            }
        });
    }

    // Clicking the dark background closes the popup.
    if (modal) {
        modal.addEventListener("click", event => {
            if (event.target === modal) {
                closeModal();
            }
        });
    }

    // Escape key closes the popup.
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && modal && !modal.hidden) {
            closeModal();
        }
    });

    /*
     * Clear cart.
     */
    if (clearCartButton) {
        clearCartButton.addEventListener("click", () => {
            openModal(
                "Are you sure you want to remove all items from your cart?",
                async () => {
                    const result = await sendCartRequest("clear");

                    if (result) {
                        window.location.reload();
                    }
                }
            );
        });
    }
});
