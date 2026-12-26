// ============================================================
//  Fashion Store — scripts du site (JavaScript sans bibliothèque)
// ============================================================

// 1. Les 58 wilayas et quelques communes
const algeriaData = [
    { code: "01", name: "01 - Adrar", communes: ["Adrar", "Reggane", "Timimoun", "Zaouiat Kounta", "Aoulef"] },
    { code: "02", name: "02 - Chlef", communes: ["Chlef", "Oued Fodda", "Boukadir", "Ténès", "Ouled Fares"] },
    { code: "03", name: "03 - Laghouat", communes: ["Laghouat", "Aflou", "Ain Madhi", "Hassi R'Mel", "Ksar El Hirane"] },
    { code: "04", name: "04 - Oum El Bouaghi", communes: ["Oum El Bouaghi", "Ain Beida", "Ain M'lila", "Ain Fakroun"] },
    { code: "05", name: "05 - Batna", communes: ["Batna", "Barika", "Arris", "Merouana", "Aïn Touta", "N'Gaous"] },
    { code: "06", name: "06 - Béjaïa", communes: ["Béjaïa", "Amizour", "Akbou", "El Kseur", "Sidi Aïch"] },
    { code: "07", name: "07 - Biskra", communes: ["Biskra", "Tolga", "Ouled Djellal", "Sidi Okba", "El Kantara"] },
    { code: "08", name: "08 - Béchar", communes: ["Béchar", "Kenadsa", "Taghit", "Abadla", "Beni Abbes"] },
    { code: "09", name: "09 - Blida", communes: ["Blida", "Boufarik", "Ouled Yaïch", "El Affroun", "Larbaa"] },
    { code: "10", name: "10 - Bouira", communes: ["Bouira", "Lakhdaria", "Sour El Ghozlane", "Aïn Bessem"] },
    { code: "11", name: "11 - Tamanrasset", communes: ["Tamanrasset", "In Salah", "In Amguel", "Idles"] },
    { code: "12", name: "12 - Tébessa", communes: ["Tébessa", "Bir El Ater", "Cheria", "Ouenza", "Negrine"] },
    { code: "13", name: "13 - Tlemcen", communes: ["Tlemcen", "Maghnia", "Ghazaouet", "Remchi", "Nedroma"] },
    { code: "14", name: "14 - Tiaret", communes: ["Tiaret", "Sougueur", "Frenda", "Ksar Chellala", "Mahdia"] },
    { code: "15", name: "15 - Tizi Ouzou", communes: ["Tizi Ouzou", "Azazga", "Larbaa Nath Irathen", "Tigzirt"] },
    { code: "16", name: "16 - Algiers", communes: ["Bab El Oued", "Sidi M'Hamed", "El Harrach", "Kouba", "Zeralda", "Hydra", "Ben Aknoun", "Bourouba"] },
    { code: "17", name: "17 - Djelfa", communes: ["Djelfa", "Hassi Bahbah", "Ain Oussera", "Messaad"] },
    { code: "18", name: "18 - Jijel", communes: ["Jijel", "Taher", "El Milia", "Chekfa", "Alenned"] },
    { code: "19", name: "19 - Sétif", communes: ["Sétif", "El Eulma", "Ain Oulmene", "Ain Arnat", "Bouandas"] },
    { code: "20", name: "20 - Saïda", communes: ["Saïda", "Ain El Hadjar", "Youb", "Sidi Boubekeur"] },
    { code: "21", name: "21 - Skikda", communes: ["Skikda", "El Harrouch", "Collo", "Azzaba", "Tamalous"] },
    { code: "22", name: "22 - Sidi Bel Abbès", communes: ["Sidi Bel Abbès", "Telagh", "Sfisef", "Ben Badis"] },
    { code: "23", name: "23 - Annaba", communes: ["Annaba", "El Bouni", "Sidi Amar", "Berrahal", "Chetaïbi"] },
    { code: "24", name: "24 - Guelma", communes: ["Guelma", "Oued Zenati", "Bouchegouf", "Heliopolis", "Hammam Debagh"] },
    { code: "25", name: "25 - Constantine", communes: ["Constantine", "El Khroub", "Hamma Bouziane", "Didouche Mourad"] },
    { code: "26", name: "26 - Médéa", communes: ["Médéa", "Ksar El Boukhari", "Beriaghia", "Beni Slimane"] },
    { code: "27", name: "27 - Mostaganem", communes: ["Mostaganem", "Ain Nouissy", "Bouguirat", "Sidi Ali"] },
    { code: "28", name: "28 - M'Sila", communes: ["M'Sila", "Bou Saâda", "Sidi Aïssa", "Maadid"] },
    { code: "29", name: "29 - Mascara", communes: ["Mascara", "Sig", "Mohammadia", "Ghriss", "Tighennif"] },
    { code: "30", name: "30 - Ouargla", communes: ["Ouargla", "Hassi Messaoud", "Touggourt", "Tebesbest"] },
    { code: "31", name: "31 - Oran", communes: ["Oran", "Es Senia", "Bir El Djir", "Arzew", "Aïn El Turk"] },
    { code: "32", name: "32 - El Bayadh", communes: ["El Bayadh", "Brezina", "Bougtob", "Rogassa"] },
    { code: "33", name: "33 - Illizi", communes: ["Illizi", "Djanet", "In Amenas"] },
    { code: "34", name: "34 - Bordj Bou Arréridj", communes: ["Bordj Bou Arréridj", "Ras El Oued", "Mansoura"] },
    { code: "35", name: "35 - Boumerdès", communes: ["Boumerdès", "Dellys", "Boudouaou", "Khemis El Khechna"] },
    { code: "36", name: "36 - El Tarf", communes: ["El Tarf", "El Kala", "Dréan", "Ben M'Hidi"] },
    { code: "37", name: "37 - Tindouf", communes: ["Tindouf", "Oum El Assel"] },
    { code: "38", name: "38 - Tissemsilt", communes: ["Tissemsilt", "Lardjem", "Theniet El Had"] },
    { code: "39", name: "39 - El Oued", communes: ["El Oued", "Guémar", "Bayadha", "Robbah"] },
    { code: "40", name: "40 - Khenchela", communes: ["Khenchela", "Kaïs", "Chechar", "Ouled Rechache"] },
    { code: "41", name: "41 - Souk Ahras", communes: ["Souk Ahras", "Sedrata", "M'daourouch", "Taoura"] },
    { code: "42", name: "42 - Tipaza", communes: ["Tipaza", "Cherchell", "Kolea", "Bou Ismail", "Hadjout"] },
    { code: "43", name: "43 - Mila", communes: ["Mila", "Chelghoum Laïd", "Grarem Gouga", "Ferdjioua"] },
    { code: "44", name: "44 - Aïn Defla", communes: ["Aïn Defla", "Khemis Miliana", "Miliana", "El Attaf"] },
    { code: "45", name: "45 - Naâma", communes: ["Naâma", "Aïn Séfra", "Mécheria"] },
    { code: "46", name: "46 - Aïn Témouchent", communes: ["Aïn Témouchent", "Béni Saf", "Hammam Bouhadjar"] },
    { code: "47", name: "47 - Ghardaïa", communes: ["Ghardaïa", "Metlili", "Bounoura", "El Guerrara"] },
    { code: "48", name: "48 - Relizane", communes: ["Relizane", "Oued Rhiou", "Ammi Moussa", "Mazouna"] },
    { code: "49", name: "49 - El M'Ghair", communes: ["El M'Ghair", "Djamaa"] },
    { code: "50", name: "50 - El Meniaa", communes: ["El Meniaa", "Hassi Gara"] },
    { code: "51", name: "51 - Ouled Djellal", communes: ["Ouled Djellal", "Sidi Khaled"] },
    { code: "52", name: "52 - Bordj Badji Mokhtar", communes: ["Bordj Badji Mokhtar"] },
    { code: "53", name: "53 - Béni Abbès", communes: ["Beni Abbes", "Kerzaz"] },
    { code: "54", name: "54 - Timimoun", communes: ["Timimoun", "Aougrout"] },
    { code: "55", name: "55 - Touggourt", communes: ["Touggourt", "Temacine"] },
    { code: "56", name: "56 - Djanet", communes: ["Djanet", "Bordj El Haouas"] },
    { code: "57", name: "57 - In Salah", communes: ["In Salah", "Foggaret Ezzaouia"] },
    { code: "58", name: "58 - In Guezzam", communes: ["In Guezzam", "Tin Zaouatine"] }
];

// 2. Prix de livraison (même règle que shipping_cost() en PHP)
function shippingCost(code, type) {
    const home = type === "home";
    if (code === 16) return home ? 400 : 250;
    if ([9, 15, 35, 42].includes(code)) return home ? 500 : 350;
    if ([11, 33, 37, 45, 47, 52, 53, 56, 57, 58].includes(code)) return home ? 950 : 700;
    return home ? 700 : 450;
}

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

    // 6. Panier : wilayas, communes et calcul du total en direct
    const wilayaSelect = document.getElementById("wilaya");
    const communeSelect = document.getElementById("commune");
    const summary = document.getElementById("order-summary");
    if (!wilayaSelect || !communeSelect || !summary) return;

    const subtotal = parseInt(summary.dataset.subtotal) || 0;
    const addressField = document.getElementById("address-field");

    wilayaSelect.innerHTML = '<option value="">Select wilaya</option>';
    algeriaData.forEach(function (w) {
        wilayaSelect.add(new Option(w.name, w.code));
    });

    function fillCommunes() {
        const w = algeriaData.find(function (x) { return x.code === wilayaSelect.value; });
        communeSelect.innerHTML = '<option value="">' + (w ? "Select commune" : "Choose a wilaya first") + "</option>";
        communeSelect.disabled = !w;
        if (w) w.communes.forEach(function (c) { communeSelect.add(new Option(c, c)); });
    }

    function updateTotal() {
        const type = (document.querySelector('input[name="shipping_type"]:checked') || {}).value || "desk";
        addressField.hidden = type !== "home";
        document.querySelectorAll(".ship-option").forEach(function (o) {
            o.classList.toggle("active", o.querySelector("input").checked);
        });
        const code = parseInt(wilayaSelect.value);
        if (!code) {
            document.getElementById("summary-shipping").textContent = "Choose a wilaya";
            document.getElementById("summary-total").textContent = formatDZD(subtotal);
            return;
        }
        const ship = shippingCost(code, type);
        document.getElementById("summary-shipping").textContent = formatDZD(ship);
        document.getElementById("summary-total").textContent = formatDZD(subtotal + ship);
    }

    wilayaSelect.addEventListener("change", function () { fillCommunes(); updateTotal(); });
    document.querySelectorAll('input[name="shipping_type"]').forEach(function (r) {
        r.addEventListener("change", updateTotal);
    });

    // Restaurer les valeurs après une erreur de validation
    if (wilayaSelect.dataset.old) {
        wilayaSelect.value = wilayaSelect.dataset.old;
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
