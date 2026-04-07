/* =========================================================
   CUSTOM SELECT DROPDOWN (für Attribut-Auswahl)
   ========================================================= */

/* ---------------------------------------------------------
   Öffnet oder schließt das Dropdown-Menü
--------------------------------------------------------- */
function toggleDropdown() {
    const panel = document.getElementById("dropdownPanel");

    // Wenn sichtbar → verstecken, sonst → anzeigen
    panel.style.display = panel.style.display === "block" ? "none" : "block";
}

/* ---------------------------------------------------------
   Filtert die Optionen im Custom-Dropdown anhand des Suchfeldes
--------------------------------------------------------- */
function filterOptions() {
    let input = document.getElementById("attrSearch").value.toLowerCase();
    let options = document.querySelectorAll(".custom-option");

    options.forEach(opt => {
        opt.style.display = opt.textContent.toLowerCase().includes(input)
            ? "block"
            : "none";
    });
}

/* ---------------------------------------------------------
   Wird ausgeführt, wenn der Benutzer eine Option anklickt
--------------------------------------------------------- */
function selectAttribute(value) {

    // Wert in das versteckte Input-Feld schreiben (für GET/POST)
    document.getElementById("selectedColumn").value = value;

    // Sichtbaren Text aktualisieren
    document.querySelector(".custom-select-display").textContent = value;

    // Dropdown schließen
    document.getElementById("dropdownPanel").style.display = "none";
}



/* =========================================================
   KLASSISCHES SELECT-FILTER (falls du es noch irgendwo nutzt)
   ========================================================= */

/* ---------------------------------------------------------
   Filtert ein normales <select> anhand eines Suchfeldes
   (wird nur benötigt, wenn du irgendwo noch ein echtes Select nutzt)
--------------------------------------------------------- */
function filterSelect() {
    let input = document.getElementById("attrSearch").value.toLowerCase();
    let options = document.getElementById("attrSelect").options;

    for (let i = 0; i < options.length; i++) {
        let txt = options[i].text.toLowerCase();
        options[i].style.display = txt.includes(input) ? "" : "none";
    }
}



/* =========================================================
   CHECKBOXEN – ALLE AN-/ABWÄHLEN
   ========================================================= */

/* ---------------------------------------------------------
   Aktiviert/Deaktiviert alle Checkboxen in der Tabelle
--------------------------------------------------------- */
function toggleAll(source) {
    const checkboxes = document.querySelectorAll(".row-check");

    checkboxes.forEach(cb => {
        cb.checked = source.checked;
    });
}
