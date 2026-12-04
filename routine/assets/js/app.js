// app.js - small JavaScript for the routine module

// 1. Customize Routine: drag and drop to change the order (uses the SortableJS library)
var list = document.getElementById('sortlist');
var orderInput = document.getElementById('orderInput');

if (list && orderInput) {
    function updateOrder() {
        var ids = [];
        var items = list.getElementsByTagName('li');
        for (var i = 0; i < items.length; i++) {
            ids.push(items[i].getAttribute('data-id'));
        }
        orderInput.value = ids.join(',');
    }
    Sortable.create(list, { handle: '.handle', animation: 150, onEnd: updateOrder });
    updateOrder();
}

// 2. Add Activity / Add Child: show a preview of the picture or icon
var previewTile = document.getElementById('previewTile');

if (previewTile) {
    var radios = document.querySelectorAll('.presets input');
    for (var r = 0; r < radios.length; r++) {
        radios[r].addEventListener('change', function () {
            previewTile.innerHTML = '<span>' + this.value + '</span>';
        });
    }

    var fileInput = document.getElementById('pictureInput');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files.length > 0) {
                previewTile.innerHTML = '<img alt="" src="' + URL.createObjectURL(fileInput.files[0]) + '">';
            }
        });
    }
}

// 3. Child Mode: countdown timer
var timer = document.getElementById('timer');

if (timer) {
    var total = parseInt(timer.getAttribute('data-total'));
    var left = parseInt(timer.getAttribute('data-remaining'));
    var running = timer.getAttribute('data-running') == '1';
    var ring = document.getElementById('ring');
    var timeText = document.getElementById('timeText');
    var timeLeft = document.getElementById('timeLeft');
    var circle = 2 * Math.PI * 52;
    ring.style.strokeDasharray = circle;

    function twoDigits(n) {
        if (n < 10) {
            return '0' + n;
        }
        return '' + n;
    }

    function showTime() {
        var minutes = Math.floor(left / 60);
        var seconds = left % 60;
        timeText.textContent = twoDigits(minutes) + ':' + twoDigits(seconds);
        ring.style.strokeDashoffset = circle * (1 - left / total);
        if (left > 0) {
            timeLeft.textContent = 'Time left: ' + minutes + ' min ' + seconds + ' sec';
        } else if (running) {
            timeLeft.textContent = 'Time is up. Press I am done when you finish.';
        } else {
            timeLeft.textContent = 'Ready when you are';
        }
    }

    showTime();
    if (running) {
        var interval = setInterval(function () {
            if (left > 0) {
                left = left - 1;
                showTime();
            } else {
                clearInterval(interval);
            }
        }, 1000);
    }
}

// 4. M-CHAT-R screening: count how many questions are answered
var screeningForm = document.getElementById('scrForm');

if (screeningForm) {
    var bar = document.getElementById('scrBar');
    var counter = document.getElementById('scrCount');

    function countAnswers() {
        var answered = screeningForm.querySelectorAll('input[type=radio]:checked').length;
        counter.textContent = answered;
        bar.style.width = (answered / 20 * 100) + '%';
    }
    screeningForm.addEventListener('change', countAnswers);
    countAnswers();
}
