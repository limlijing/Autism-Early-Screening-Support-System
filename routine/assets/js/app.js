/* ---------- Parent: drag and drop ordering ---------- */
(function () {
  var list = document.getElementById('sortlist');
  var input = document.getElementById('orderInput');
  if (!list || !input || typeof Sortable === 'undefined') return;

  function updateOrder() {
    var ids = [];
    list.querySelectorAll('li').forEach(function (li) { ids.push(li.dataset.id); });
    input.value = ids.join(',');
  }
  Sortable.create(list, { handle: '.handle', animation: 150, onEnd: updateOrder });
  updateOrder();
})();

/* ---------- Child: visual timer ---------- */
(function () {
  var t = document.getElementById('timer');
  if (!t) return;
  var total = parseInt(t.dataset.total, 10);
  var left = parseInt(t.dataset.remaining, 10);
  var running = t.dataset.running === '1';
  var ring = document.getElementById('ring');
  var text = document.getElementById('timeText');
  var C = 2 * Math.PI * 52;
  ring.style.strokeDasharray = C;

  function draw() {
    var m = Math.floor(left / 60), s = left % 60;
    text.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    ring.style.strokeDashoffset = C * (1 - (total ? left / total : 0));
    if (running && left === 0) text.textContent = 'Time is up';
  }
  draw();
  if (running) {
    var iv = setInterval(function () {
      if (left > 0) { left--; draw(); } else { clearInterval(iv); }
    }, 1000);
  }
})();

/* ---------- Child: rest options ---------- */
(function () {
  var b = document.getElementById('restBtn');
  var p = document.getElementById('restPanel');
  if (b && p) b.addEventListener('click', function () { p.hidden = !p.hidden; });
})();
