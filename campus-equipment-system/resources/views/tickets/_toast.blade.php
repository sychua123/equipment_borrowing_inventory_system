{{-- Author: Lai Chee Kit · Module 4: toast messages (pop-ups in the top-right corner)
     1) Messages from the server: the last action's result and every validation error.
     2) An instant check of picked photos (type and size) before the form is sent.
     Text is shown with textContent and passed in with @json, so it is never run as HTML. --}}
@php
  $toasts = [];
  if (session('success')) $toasts[] = ['type' => 'good', 'text' => session('success')];
  if (session('error')) $toasts[] = ['type' => 'error', 'text' => session('error')];
  foreach (array_unique(array_merge($errors->all(), $errors->bulk->all())) as $message) {
      $toasts[] = ['type' => 'error', 'text' => $message];
  }
@endphp

<div class="m4-toasts" id="m4-toasts" aria-live="polite"></div>

<script>
  (function () {
    const box = document.getElementById('m4-toasts');

    // Show one toast; errors stay longer than good news
    window.m4Toast = function (text, type = 'error') {
      const toast = document.createElement('div');
      toast.className = 'm4-toast m4-toast-' + type;
      toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

      const message = document.createElement('span');
      message.textContent = text;

      const close = document.createElement('button');
      close.type = 'button';
      close.textContent = '×';
      close.setAttribute('aria-label', 'Close message');
      close.addEventListener('click', () => toast.remove());

      toast.append(message, close);
      box.append(toast);
      setTimeout(() => toast.remove(), type === 'error' ? 8000 : 5000);
    };

    // 1) Messages from the server
    @json($toasts).forEach((t) => window.m4Toast(t.text, t.type));

    // 1b) Confirm dialog for risky buttons: a form with data-confirm-title asks first.
    //     It replaces the plain browser confirm() box with one in the Module 4 style.
    const dialog = document.createElement('dialog');
    dialog.className = 'm4-confirm';
    dialog.setAttribute('aria-labelledby', 'm4-confirm-title');
    dialog.innerHTML =
      '<div class="m4-confirm-icon" aria-hidden="true">!</div>' +
      '<h2 id="m4-confirm-title"></h2>' +
      '<p class="m4-confirm-text"></p>' +
      '<div class="m4-confirm-buttons">' +
      '  <button type="button" class="m4-confirm-cancel"></button>' +
      '  <button type="button" class="m4-confirm-ok"></button>' +
      '</div>';
    box.after(dialog);
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!form.dataset.confirmTitle || form.dataset.confirmed === '1') return;
      event.preventDefault();
      pendingForm = form;
      dialog.querySelector('h2').textContent = form.dataset.confirmTitle;
      dialog.querySelector('.m4-confirm-text').textContent = form.dataset.confirmText || '';
      dialog.querySelector('.m4-confirm-ok').textContent = form.dataset.confirmOk || 'Yes';
      dialog.querySelector('.m4-confirm-cancel').textContent = form.dataset.confirmCancel || 'Cancel';
      dialog.showModal();
      dialog.querySelector('.m4-confirm-cancel').focus(); // the safe choice has focus
    });

    dialog.querySelector('.m4-confirm-cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); }); // click outside
    dialog.querySelector('.m4-confirm-ok').addEventListener('click', () => {
      const ok = dialog.querySelector('.m4-confirm-ok');
      ok.disabled = true;
      pendingForm.dataset.confirmed = '1';
      HTMLFormElement.prototype.submit.call(pendingForm);
    });

    // 2) Photo picker: each pick ADDS photos (it does not replace the earlier ones),
    //    every photo gets a preview with an × to take it out, and the 3-photo limit
    //    counts photos already on the ticket when editing it (a new reply starts at 0). The server checks everything again.
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('input[type=file][data-max-kb]').forEach(setUpPicker);
    });

    function setUpPicker(input) {
      const form = input.form;
      const maxKb = Number(input.dataset.maxKb);
      const maxCount = Number(input.dataset.maxCount);
      const label = input.closest('label');
      let picked = []; // the photos chosen so far

      // The previews sit outside the <label>, so clicking × does not open the file window
      const list = document.createElement('div');
      list.className = 'm4-picked';
      const counter = document.createElement('p');
      counter.className = 'hint';
      (label || input).after(list, counter);

      // Photos already on the ticket that will stay (edit page: unticked "Remove" boxes)
      function usedSlots() {
        const removed = form.querySelectorAll('input[name="remove_photos[]"]:checked').length;
        return Number(input.dataset.used || 0) - removed;
      }

      function freeSlots() {
        return maxCount - usedSlots() - picked.length;
      }

      // Put the chosen photos back into the real input, so they are sent with the form
      function sync() {
        const files = new DataTransfer();
        picked.forEach((file) => files.items.add(file));
        input.files = files.files;
        draw();
      }

      function draw() {
        list.replaceChildren(...picked.map((file, index) => {
          const item = document.createElement('div');
          item.className = 'm4-picked-item';

          const img = document.createElement('img');
          img.src = URL.createObjectURL(file);
          img.alt = file.name;
          img.onload = () => URL.revokeObjectURL(img.src);

          const name = document.createElement('small');
          name.textContent = file.name;

          const remove = document.createElement('button');
          remove.type = 'button';
          remove.textContent = '×';
          remove.setAttribute('aria-label', 'Remove ' + file.name);
          remove.addEventListener('click', () => {
            picked.splice(index, 1);
            sync();
          });

          item.append(img, remove, name);
          return item;
        }));
        counter.textContent = (usedSlots() + picked.length) + ' of ' + maxCount + ' photo slots used.';
      }

      input.addEventListener('change', () => {
        for (const file of input.files) {
          if (!/\.(jpe?g|png)$/i.test(file.name)) {
            window.m4Toast('"' + file.name + '" is not a JPG or PNG photo.');
          } else if (file.size > maxKb * 1024) {
            window.m4Toast('"' + file.name + '" is ' + (file.size / 1048576).toFixed(1) + ' MB. Each photo must be 2 MB or smaller.');
          } else if (freeSlots() <= 0) {
            window.m4Toast('A ' + (input.dataset.owner || 'ticket') + ' can have at most ' + maxCount + ' photos. Remove one with × before adding "' + file.name + '".');
          } else {
            picked.push(file);
          }
        }
        sync();
      });

      // Edit page: ticking "Remove" on a current photo frees a slot
      form.querySelectorAll('input[name="remove_photos[]"]').forEach((box) => {
        box.addEventListener('change', () => {
          if (freeSlots() < 0) {
            box.checked = !box.checked;
            window.m4Toast('Take out one new photo with × first, so the ticket stays at ' + maxCount + ' photos or fewer.');
          }
          draw();
        });
      });

      draw();
    }
  })();
</script>
