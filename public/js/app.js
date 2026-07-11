/* ---------------------------------------------------------------------------
   PHP Store: progressive enhancement.

   The site is fully usable with JavaScript turned off, because every action is
   a normal form submit handled by PHP. This script only adds nicer behaviour on
   top: it never becomes required. That is the "progressive enhancement" idea.
--------------------------------------------------------------------------- */

(function () {
    "use strict";

    /**
     * Format an integer number of pence as a pound string, mirroring the PHP
     * money() helper so the client and server agree.
     */
    function formatMoney(pence) {
        return "£" + (pence / 100).toFixed(2);
    }

    /**
     * On the cart page, recalculate the visible line totals and grand total as
     * the shopper edits quantity inputs, before they press Update. This is a
     * preview only; the server stays the source of truth once the form submits.
     */
    function liveCartTotals() {
        var rows = document.querySelectorAll(".cart-table tbody tr");
        var totalCell = document.querySelector(".total-value");
        if (rows.length === 0 || !totalCell) {
            return;
        }

        function recalc() {
            var grand = 0;
            rows.forEach(function (row) {
                var qtyInput = row.querySelector('input[name="quantity"]');
                var lineCell = row.querySelector('[data-label="Line total"]');
                var priceCell = row.querySelector('[data-label="Price"]');
                if (!qtyInput || !lineCell || !priceCell) {
                    return;
                }
                // Parse "£12.99" back into pence.
                var price = Math.round(parseFloat(priceCell.textContent.replace(/[^0-9.]/g, "")) * 100);
                var qty = Math.max(0, parseInt(qtyInput.value, 10) || 0);
                var line = price * qty;
                lineCell.textContent = formatMoney(line);
                grand += line;
            });
            totalCell.textContent = formatMoney(grand);
        }

        rows.forEach(function (row) {
            var qtyInput = row.querySelector('input[name="quantity"]');
            if (qtyInput) {
                qtyInput.addEventListener("input", recalc);
            }
        });
    }

    /**
     * Ask before removing a cart line, so an accidental click is recoverable.
     */
    function confirmRemovals() {
        document.querySelectorAll('form[action$="/cart/remove"]').forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (!window.confirm("Remove this item from your cart?")) {
                    event.preventDefault();
                }
            });
        });
    }

    /**
     * Stop the checkout form being submitted twice by a double click.
     */
    function preventDoubleSubmit() {
        document.querySelectorAll('form[action$="/checkout"]').forEach(function (form) {
            form.addEventListener("submit", function () {
                var button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.textContent = "Placing order...";
                }
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        liveCartTotals();
        confirmRemovals();
        preventDoubleSubmit();
    });
})();
