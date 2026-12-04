




// Client-side validation: runs before the form is sent to PHP (PHP validates again).

document.querySelectorAll('form[data-validate]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    var bad = null;
    f.querySelectorAll('input,select,textarea').forEach(function (el) {
      el.classList.remove('bad');
      if (!el.disabled && !el.checkValidity()) { el.classList.add('bad'); bad = bad || el; }
    });
    if (bad) { ev.preventDefault(); bad.reportValidity(); bad.focus(); }
  });
});
