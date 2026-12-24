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
});
