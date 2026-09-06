// ============================================================
// MediQuick - Basic JavaScript (no AJAX / no API)
// ============================================================

document.addEventListener("DOMContentLoaded", function () {

    // Show / hide card details on checkout
    var paySelect = document.getElementById("payment_method");
    var cardBox = document.getElementById("cardDetailsBox");
    if (paySelect && cardBox) {
        function toggleCardBox() {
            if (paySelect.value === "card") {
                cardBox.classList.add("show");
            } else {
                cardBox.classList.remove("show");
            }
        }
        paySelect.addEventListener("change", toggleCardBox);
        toggleCardBox();
    }

    // Format card number
    var cardNum = document.getElementById("card_number");
    if (cardNum) {
        cardNum.addEventListener("input", function () {
            var v = this.value.replace(/\D/g, "").slice(0, 19);
            this.value = v.replace(/(.{4})/g, "$1 ").trim();
        });
    }

    // Format expiry MM/YY
    var cardExp = document.getElementById("card_expiry");
    if (cardExp) {
        cardExp.addEventListener("input", function () {
            var v = this.value.replace(/\D/g, "").slice(0, 4);
            if (v.length >= 3) {
                this.value = v.slice(0, 2) + "/" + v.slice(2);
            } else {
                this.value = v;
            }
        });
    }

    // CVV digits only
    var cardCvv = document.getElementById("card_cvv");
    if (cardCvv) {
        cardCvv.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "").slice(0, 4);
        });
    }

    // Password show / hide for all .password-toggle buttons
    document.querySelectorAll(".password-toggle").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var wrap = this.closest(".password-wrap");
            if (!wrap) return;
            var input = wrap.querySelector("input");
            if (!input) return;

            if (input.type === "password") {
                input.type = "text";
                this.innerHTML = '<i class="bi bi-eye-slash"></i>';
            } else {
                input.type = "password";
                this.innerHTML = '<i class="bi bi-eye"></i>';
            }
        });
    });
});
