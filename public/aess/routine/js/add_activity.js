// add_activity.js - show the chosen icon in the big preview box

var previewBox = document.getElementById("previewBox");
var radios = document.querySelectorAll(".icon-grid input");

for (var i = 0; i < radios.length; i++) {
    radios[i].addEventListener("change", function () {
        previewBox.textContent = this.value;
    });
}
