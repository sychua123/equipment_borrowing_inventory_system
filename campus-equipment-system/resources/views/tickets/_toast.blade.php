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

    // 2) Check photos as soon as they are picked, so the user knows before sending the form
    document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('input[type=file][data-max-kb]').forEach((input) => {
      input.addEventListener('change', () => {
        const maxKb = Number(input.dataset.maxKb);
        const maxCount = Number(input.dataset.maxCount);
        const problems = [];

        if (input.files.length > maxCount) {
          problems.push('You can add at most ' + maxCount + ' photos.');
        }
        for (const file of input.files) {
          if (!/\.(jpe?g|png)$/i.test(file.name)) {
            problems.push('"' + file.name + '" is not a JPG or PNG photo.');
          } else if (file.size > maxKb * 1024) {
            problems.push('"' + file.name + '" is ' + (file.size / 1048576).toFixed(1) + ' MB. Each photo must be 2 MB or smaller.');
          }
        }

        if (problems.length > 0) {
          problems.forEach((text) => window.m4Toast(text));
          input.value = ''; // remove the wrong files so they are not sent
        }
      });
    }));
  })();
</script>
