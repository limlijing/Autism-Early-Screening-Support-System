// oku_form.js - BPPOKU form helpers

// Show the "Lain-lain" box only when "Lain-lain" is chosen.
function updateConditionalFields() {
    document.querySelectorAll('[data-show-when]').forEach(function (box) {
        var rule = box.dataset.showWhen.split('=');
        var chosen = document.querySelector('input[name="' + rule[0] + '"]:checked');
        box.hidden = !(chosen && chosen.value === rule[1]);
    });
}

document.querySelectorAll('.choice-group input').forEach(function (radio) {
    radio.addEventListener('change', updateConditionalFields);
});
updateConditionalFields();

// Copy the permanent address to the mailing address of the next of kin.
var pairs = [
    ['waris_address', 'waris_mailing_address'],
    ['waris_postcode', 'waris_mailing_postcode'],
    ['waris_city', 'waris_mailing_city'],
    ['waris_state', 'waris_mailing_state']
];

function field(name) {
    return document.getElementById('f_' + name);
}

function copyAddress() {
    pairs.forEach(function (pair) {
        field(pair[1]).value = field(pair[0]).value;
    });
}

var same = document.getElementById('sameAddress');

// Tick the box if the two addresses are already the same
same.checked = pairs.every(function (pair) {
    return field(pair[0]).value !== '' && field(pair[0]).value === field(pair[1]).value;
});

same.addEventListener('change', function () {
    if (same.checked) {
        copyAddress();
    }
});

pairs.forEach(function (pair) {
    field(pair[0]).addEventListener('input', function () {
        if (same.checked) {
            copyAddress();
        }
    });
    field(pair[0]).addEventListener('change', function () {
        if (same.checked) {
            copyAddress();
        }
    });
});

// Numbers only in MyKad and postcode boxes
document.querySelectorAll('[inputmode="numeric"]').forEach(function (input) {
    input.addEventListener('input', function () {
        input.value = input.value.replace(/\D/g, '');
    });
});
