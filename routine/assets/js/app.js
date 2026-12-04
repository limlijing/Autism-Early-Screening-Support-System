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

/* ---------- Parent: add activity preview ---------- */
(function () {
  var tile = document.getElementById('previewTile');
  if (!tile) return;
  var icon = document.getElementById('previewIcon');
  document.querySelectorAll('.presets input').forEach(function (r) {
    r.addEventListener('change', function () {
      tile.innerHTML = '<span id="previewIcon"></span>';
      document.getElementById('previewIcon').textContent = r.value;
    });
  });
  var file = document.getElementById('pictureInput');
  if (file) file.addEventListener('change', function () {
    if (file.files && file.files[0]) {
      tile.innerHTML = '<img alt="" src="' + URL.createObjectURL(file.files[0]) + '">';
    }
  });
})();

/* ---------- Child: visual countdown ---------- */
(function () {
  var t = document.getElementById('timer');
  if (!t) return;
  var total = parseInt(t.dataset.total, 10);
  var left = parseInt(t.dataset.remaining, 10);
  var running = t.dataset.running === '1';
  var ring = document.getElementById('ring');
  var text = document.getElementById('timeText');
  var chip = document.getElementById('timeLeft');
  var C = 2 * Math.PI * 52;
  ring.style.strokeDasharray = C;

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function draw() {
    var m = Math.floor(left / 60), s = left % 60;
    text.textContent = pad(m) + ':' + pad(s);
    ring.style.strokeDashoffset = C * (1 - (total ? left / total : 0));
    chip.textContent = left > 0 ? 'Time left: ' + m + ' min ' + s + ' sec' : (running ? 'Time is up. Press I am done when you finish.' : 'Ready when you are');
  }
  draw();
  if (running) {
    var iv = setInterval(function () {
      if (left > 0) { left--; draw(); } else { clearInterval(iv); draw(); }
    }, 1000);
  }
})();

/* ---------- Parent: screening progress ---------- */
(function () {
  var form = document.getElementById('scrForm');
  if (!form) return;
  var bar = document.getElementById('scrBar');
  var count = document.getElementById('scrCount');
  function update() {
    var n = form.querySelectorAll('input[type=radio]:checked').length;
    count.textContent = n;
    bar.style.width = (n / 20 * 100) + '%';
  }
  form.addEventListener('change', update);
  update();
})();
