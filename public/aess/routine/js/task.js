// task.js - countdown timer of the activity

var timer = document.getElementById("timer");
var ringFront = document.getElementById("ringFront");
var timerText = document.getElementById("timerText");
var timeChip = document.getElementById("timeChip");

var total = parseInt(timer.getAttribute("data-total"));
var secondsLeft = parseInt(timer.getAttribute("data-remaining"));
var running = timer.getAttribute("data-running") === "1";

// length of the circle line
var circle = 2 * Math.PI * 52;
ringFront.style.strokeDasharray = circle;

function twoDigits(number) {
    if (number < 10) {
        return "0" + number;
    }
    return "" + number;
}

function showTime() {
    var minutes = Math.floor(secondsLeft / 60);
    var seconds = secondsLeft % 60;

    timerText.textContent = twoDigits(minutes) + ":" + twoDigits(seconds);
    ringFront.style.strokeDashoffset = circle * (1 - secondsLeft / total);

    if (secondsLeft > 0) {
        timeChip.textContent = "Time left: " + minutes + " min " + seconds + " sec";
    } else if (running) {
        timeChip.textContent = "Time is up. Press I am done when you finish.";
    } else {
        timeChip.textContent = "Ready when you are";
    }
}

showTime();

// count down every second, only if the activity already started
if (running) {
    var interval = setInterval(function () {
        if (secondsLeft > 0) {
            secondsLeft = secondsLeft - 1;
            showTime();
        } else {
            clearInterval(interval);
        }
    }, 1000);
}
