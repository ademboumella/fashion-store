// ============================================================
//  Fashion Store — petits scripts de l'espace admin
// ============================================================
document.addEventListener("DOMContentLoaded", function () {

    // Demande de confirmation avant une action dangereuse (supprimer…)
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // Cliquer sur une ligne du tableau ouvre la commande
    document.querySelectorAll("tr[data-href]").forEach(function (row) {
        row.addEventListener("click", function (e) {
            if (e.target.closest("a, button, form")) return;
            window.location = row.dataset.href;
        });
    });

    // Aperçu de la photo choisie avant l'envoi
    const fileInput = document.getElementById("product_image");
    const preview = document.getElementById("image-preview");
    if (fileInput && preview) {
        fileInput.addEventListener("change", function () {
            const file = fileInput.files[0];
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            const hint = document.querySelector(".upload-hint");
            if (hint) hint.hidden = true;
        });
    }

    // Couleurs du produit : ajouter / retirer une ligne, aperçu de la photo, pastille d'après le nom.
    // Tant qu'il reste une couleur, le stock se saisit par couleur : le bloc « Stock per size » est caché.
    const colorRows = document.getElementById("color-rows");
    const colorTemplate = document.getElementById("color-row-template");
    const addColor = document.getElementById("add-color");
    if (colorRows && colorTemplate && addColor) {
        const sizeStock = document.getElementById("size-stock");
        const knownHex = {};
        document.querySelectorAll("#color-names option").forEach(function (o) {
            knownHex[o.value.toLowerCase()] = o.dataset.hex;
        });

        // Numéro libre pour une nouvelle ligne (après une erreur, n1, n2… sont déjà là)
        let nextKey = 1;
        colorRows.querySelectorAll("input[name^='colors[n']").forEach(function (input) {
            const m = input.name.match(/^colors\[n(\d+)\]/);
            if (m) nextKey = Math.max(nextKey, Number(m[1]) + 1);
        });

        const refresh = function () {
            if (sizeStock) sizeStock.hidden = colorRows.querySelector("[data-color-row]:not(.is-removed)") !== null;
        };

        const setupRow = function (row) {
            const hex = row.querySelector("input[type=color]");
            const name = row.querySelector("input[type=text]");
            hex.addEventListener("input", function () { hex.dataset.touched = "1"; });
            name.addEventListener("input", function () {
                const known = knownHex[name.value.trim().toLowerCase()];
                if (known && !hex.dataset.touched) hex.value = known;
            });

            const file = row.querySelector("[data-color-file]");
            const preview = row.querySelector("[data-color-preview]");
            const hint = row.querySelector("[data-color-hint]");
            file.addEventListener("change", function () {
                const chosen = file.files[0];
                if (!chosen) return;
                preview.src = URL.createObjectURL(chosen);
                preview.hidden = false;
                hint.textContent = "Change the photo";
            });

            const remove = row.querySelector("[data-color-remove]");
            if (remove) {
                remove.addEventListener("change", function () {
                    row.classList.toggle("is-removed", remove.checked);
                    refresh();
                });
            }
            const del = row.querySelector("[data-color-delete]");
            if (del) {
                del.addEventListener("click", function () {
                    row.remove();
                    refresh();
                    addColor.focus();
                });
            }
        };

        colorRows.querySelectorAll("[data-color-row]").forEach(setupRow);
        addColor.addEventListener("click", function () {
            colorRows.insertAdjacentHTML("beforeend", colorTemplate.innerHTML.split("__KEY__").join("n" + nextKey++));
            const row = colorRows.lastElementChild;
            setupRow(row);
            refresh();
            row.querySelector("input[type=text]").focus();
        });
    }
});
