// ============================================================
//  Fashion Store — scripts du site (JavaScript sans bibliothèque)
// ============================================================

// Les wilayas, leurs communes et les prix de livraison viennent de la page du panier (cart.php).

function formatDZD(n) {
    return n.toLocaleString("en-US") + " DZD";
}

document.addEventListener("DOMContentLoaded", function () {

    // 3. Notifications (toasts) : disparaissent toutes seules
    document.querySelectorAll(".toast").forEach(function (toast, i) {
        setTimeout(function () { toast.classList.add("hide"); }, 3500 + i * 400);
        setTimeout(function () { toast.remove(); }, 4100 + i * 400);
        toast.addEventListener("click", function () { toast.remove(); });
    });

    // 4. Boutons − / + pour les quantités
    document.querySelectorAll("[data-stepper]").forEach(function (stepper) {
        const input = stepper.querySelector("input");
        stepper.querySelectorAll("[data-step]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const min = parseInt(input.min) || 1;
                const max = parseInt(input.max) || 99;
                const value = (parseInt(input.value) || min) + parseInt(btn.dataset.step);
                const next = Math.min(max, Math.max(min, value));
                if (next !== parseInt(input.value)) {
                    input.value = next;
                    input.dispatchEvent(new Event("change"));
                }
            });
        });
        if (stepper.hasAttribute("data-autosubmit")) {
            input.addEventListener("change", function () { stepper.closest("form").submit(); });
        }
    });

    // 5. Page produit : la quantité max suit le stock de la taille choisie ;
    //    choisir une couleur montre sa photo et le stock de chaque taille DANS cette couleur
    const buyForm = document.getElementById("buy-form");
    if (buyForm) {
        const qty = document.getElementById("quantity");
        const sizeHint = document.getElementById("size-hint");
        const colorHint = document.getElementById("color-hint");
        const photo = document.querySelector(".detail-media img");
        const sizeRadios = buyForm.querySelectorAll('input[name="size"]');

        const followStock = function (stock) {
            qty.max = Math.min(10, Math.max(1, stock));
            if (parseInt(qty.value) > parseInt(qty.max)) qty.value = qty.max;
        };
        const shake = function (el) {
            el.classList.remove("shake");
            void el.offsetWidth;
            el.classList.add("shake");
        };

        sizeRadios.forEach(function (radio) {
            radio.addEventListener("change", function () {
                followStock(parseInt(radio.dataset.stock) || 1);
                if (sizeHint) sizeHint.textContent = "— " + radio.value + " selected";
            });
        });

        buyForm.querySelectorAll('input[name="color_id"]').forEach(function (radio) {
            radio.addEventListener("change", function () {
                const stock = JSON.parse(radio.dataset.stock || "{}");
                sizeRadios.forEach(function (size) {
                    const n = stock[size.value] || 0;
                    size.dataset.stock = n;
                    size.disabled = n === 0;
                    if (n === 0) size.checked = false;
                    const small = buyForm.querySelector('label[for="' + size.id + '"] small');
                    if (small) small.textContent = n === 0 ? "Out" : (n <= 3 ? n + " left" : "In stock");
                });
                const size = buyForm.querySelector('input[name="size"]:checked');
                if (size) {
                    followStock(parseInt(size.dataset.stock) || 1);
                } else if (sizeHint) {
                    sizeHint.textContent = "— choose your size";
                }
                if (colorHint) colorHint.textContent = "— " + radio.dataset.name;
                if (photo && radio.dataset.image) photo.src = radio.dataset.image;
            });
        });

        buyForm.addEventListener("submit", function (e) {
            const colorPicker = buyForm.querySelector(".color-picker");
            if (colorPicker && !buyForm.querySelector('input[name="color_id"]:checked')) {
                e.preventDefault();
                shake(colorPicker);
                if (colorHint) colorHint.textContent = "— please choose a color";
                return;
            }
            if (!buyForm.querySelector('input[name="size"]:checked')) {
                e.preventDefault();
                shake(buyForm.querySelector(".size-picker"));
                if (sizeHint) sizeHint.textContent = "— please choose a size";
            }
        });
    }

    // 6. Panier : communes de la wilaya choisie et total en direct. Chaque wilaya de la liste
    //    porte ses prix (data-desk, data-home) et ses communes (data-communes) : voir cart.php.
    const wilayaSelect = document.getElementById("wilaya");
    const communeSelect = document.getElementById("commune");
    const summary = document.getElementById("order-summary");
    if (!wilayaSelect || !communeSelect || !summary) return;

    const subtotal = parseInt(summary.dataset.subtotal) || 0;
    const addressField = document.getElementById("address-field");
    const chosenWilaya = function () {
        const option = wilayaSelect.options[wilayaSelect.selectedIndex];
        return option && option.value ? option : null;
    };

    function fillCommunes() {
        const w = chosenWilaya();
        communeSelect.innerHTML = '<option value="">' + (w ? "Select commune" : "Choose a wilaya first") + "</option>";
        communeSelect.disabled = !w;
        if (w) JSON.parse(w.dataset.communes || "[]").forEach(function (c) { communeSelect.add(new Option(c, c)); });
    }

    function updateTotal() {
        const type = (document.querySelector('input[name="shipping_type"]:checked') || {}).value || "desk";
        addressField.hidden = type !== "home";
        document.querySelectorAll(".ship-option").forEach(function (o) {
            o.classList.toggle("active", o.querySelector("input").checked);
        });
        const w = chosenWilaya();
        if (!w) {
            document.getElementById("summary-shipping").textContent = "Choose a wilaya";
            document.getElementById("summary-total").textContent = formatDZD(subtotal);
            return;
        }
        const ship = parseInt(type === "home" ? w.dataset.home : w.dataset.desk) || 0;
        document.getElementById("summary-shipping").textContent = ship === 0 ? "Free" : formatDZD(ship);
        document.getElementById("summary-total").textContent = formatDZD(subtotal + ship);
    }

    wilayaSelect.addEventListener("change", function () { fillCommunes(); updateTotal(); });
    document.querySelectorAll('input[name="shipping_type"]').forEach(function (r) {
        r.addEventListener("change", updateTotal);
    });

    // Wilaya déjà choisie (après une erreur de validation, ou gardée par le navigateur) : remettre ses communes
    if (chosenWilaya()) {
        fillCommunes();
        communeSelect.value = communeSelect.dataset.old;
    }
    updateTotal();

    // 7. Validation du formulaire avant envoi (messages sous chaque champ)
    const form = document.getElementById("checkout-form");
    form.addEventListener("submit", function (e) {
        let firstInvalid = null;
        form.querySelectorAll("input[required], select[required]").forEach(function (field) {
            const ok = field.checkValidity();
            const wrapper = field.closest(".field");
            wrapper.classList.toggle("invalid", !ok);
            const msg = wrapper.querySelector(".field-error");
            if (msg && !ok && !msg.dataset.fixed) {
                msg.dataset.fixed = msg.textContent ? "1" : "";
                if (!msg.textContent) msg.textContent = "This field is required.";
            }
            if (!ok && !firstInvalid) firstInvalid = field;
        });
        const home = form.querySelector('input[name="shipping_type"]:checked').value === "home";
        const address = document.getElementById("address");
        if (home && !address.value.trim()) {
            address.closest(".field").classList.add("invalid");
            if (!firstInvalid) firstInvalid = address;
        }
        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
        } else {
            form.querySelector('button[type="submit"]').disabled = true;
            form.querySelector('button[type="submit"]').textContent = "Sending…";
        }
    });
    form.querySelectorAll(".input").forEach(function (field) {
        field.addEventListener("input", function () { field.closest(".field").classList.remove("invalid"); });
        field.addEventListener("change", function () { field.closest(".field").classList.remove("invalid"); });
    });
});
