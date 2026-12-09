// child_form.js - show the chosen photo in the preview box

var previewBox = document.getElementById("previewBox");
var photoInput = document.getElementById("photoInput");

photoInput.addEventListener("change", function () {
    if (photoInput.files.length > 0) {
        previewBox.innerHTML = '<img alt="" src="' + URL.createObjectURL(photoInput.files[0]) + '">';
    }
});
