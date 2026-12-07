(function () {
  'use strict';
  var dialog = document.getElementById('modal-work');
  if (!dialog) return;
  var form = dialog.querySelector('form'), input = document.getElementById('work-file');
  var queueBox = form.querySelector('[data-upload-queue]'), totalBox = form.querySelector('[data-upload-total]');
  var progress = totalBox.querySelector('progress'), status = form.querySelector('[data-upload-status]');
  var queue = [], uploading = false;
  function error(text, field) {
    var el = form.querySelector(field ? '[data-error-for="' + field + '"]' : '[data-form-error]');
    if (el) el.textContent = text;
  }
  function render() {
    queueBox.replaceChildren(); queueBox.hidden = !queue.length;
    queue.forEach(function (item) {
      var row = document.createElement('div'); row.className = 'upload-item';
      var image = document.createElement('img'); image.src = item.url; image.alt = 'Предпросмотр: ' + item.file.name;
      var info = document.createElement('div');
      var name = document.createElement('strong'); name.textContent = item.file.name;
      var state = document.createElement('span'); state.className = 'small'; state.textContent = item.message || 'Готово к отправке';
      info.append(name, state); row.append(image, info); queueBox.append(row);
    });
  }
  function pick(files) {
    if (uploading) return;
    var list = Array.from(files || []);
    error('', 'file'); error('');
    if (!list.length) return;
    if (list.length > 20 || list.some(function (f) { return !/^image\/(jpeg|png)$/.test(f.type) || f.size <= 0 || f.size > 10485760; })) {
      queue.forEach(function (item) { URL.revokeObjectURL(item.url); }); queue = []; render(); totalBox.hidden = true;
      error('Выберите до 20 фотографий JPG или PNG, не более 10 МБ каждая.', 'file'); input.value = ''; return;
    }
    queue.forEach(function (item) { URL.revokeObjectURL(item.url); });
    queue = list.map(function (f) { var bytes = crypto.getRandomValues(new Uint8Array(16)); var key = Array.from(bytes, function (n) { return n.toString(16).padStart(2, '0'); }).join(''); return { file: f, key: key, url: URL.createObjectURL(f), done: false, message: '' }; });
    var title = form.elements.title;
    if (!title.value) title.value = Array.from(list[0].name.replace(/\.[^.]+$/, '')).slice(0, 100).join('');
    progress.value = 0; totalBox.hidden = true; render();
  }
  input.addEventListener('change', function () { pick(input.files); });
  var dz = document.querySelector('[data-dropzone]');
  if (dz) {
    ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('is-over'); }); });
    function openFiles(files) { pick(files); if (!dialog.open) dialog.showModal(); }
    dz.addEventListener('drop', function (e) { openFiles(e.dataTransfer.files); });
    var dzInput = document.getElementById('dz-files');
    if (dzInput) dzInput.addEventListener('change', function () { openFiles(dzInput.files); dzInput.value = ''; });
  }
  dialog.addEventListener('cancel', function (e) { if (uploading) e.preventDefault(); });
  form.addEventListener('submit', async function (e) {
    e.preventDefault(); if (uploading) return;
    form.querySelectorAll('[data-error-for],[data-form-error]').forEach(function (el) { el.textContent = ''; });
    if (document.documentElement.hasAttribute('data-static')) { error('Публикация доступна только на работающем PHP-сайте.'); return; }
    if (!queue.length) { error('Выберите фотографии.', 'file'); input.focus(); return; }
    if (!form.reportValidity()) return;
    var title = form.elements.title.value.trim(), genre = form.elements.genre.value;
    if (!title || Array.from(title).length > 100) { error('Укажите название до 100 символов.', 'title'); return; }
    if (!genre) { error('Выберите жанр.', 'genre'); return; }
    var base = new FormData(form); base.delete('file');
    var controls = Array.from(dialog.querySelectorAll('input,select,button'));
    var previous = controls.map(function (el) { return el.disabled; });
    controls.forEach(function (el) { el.disabled = true; });
    uploading = true; form.setAttribute('aria-busy', 'true'); totalBox.hidden = false;
    var allBytes = queue.reduce(function (n, item) { return n + item.file.size; }, 0);
    function update(item, fraction, text) {
      item.message = text;
      var complete = queue.reduce(function (n, q) { return n + (q.done ? q.file.size : 0); }, 0);
      progress.value = Math.min(100, (complete + (item.done ? 0 : item.file.size * fraction)) / allBytes * 100);
      status.textContent = 'Сохранено ' + queue.filter(function (q) { return q.done; }).length + ' из ' + queue.length + '. ' + text;
      render();
    }
    try {
      for (var i = 0; i < queue.length; i++) {
        var item = queue[i]; if (item.done) continue;
        var data = new FormData(); base.forEach(function (value, key) { data.append(key, value); });
        data.set('file', item.file, item.file.name);
        data.set('upload_key', item.key);
        var suffix = queue.length > 1 ? ' · ' + (i + 1) : '';
        data.set('title', Array.from(title).slice(0, 100 - Array.from(suffix).length).join('') + suffix);
        update(item, 0, 'Отправляем ' + item.file.name);
        var response = await new Promise(function (resolve, reject) {
          var xhr = new XMLHttpRequest(); xhr.open('POST', form.getAttribute('data-api'));
          xhr.setRequestHeader('X-CSRF-Token', document.querySelector('meta[name=csrf-token]').content);
          xhr.setRequestHeader('Accept', 'application/json');
          xhr.timeout = 120000;
          xhr.upload.onprogress = function (event) {
            if (event.lengthComputable) {
              var fraction = event.loaded / event.total;
              update(item, Math.min(.99, fraction), fraction === 1 ? 'Файл передан. Сохраняем на сервере…' : 'Передано ' + Math.floor(fraction * 100) + '%: ' + item.file.name);
            }
          };
          xhr.onload = function () { try { var result = JSON.parse(xhr.responseText); if (xhr.status >= 200 && xhr.status < 300 && result.ok) resolve(result); else reject(result); } catch (_) { reject({error:'Ошибка ответа сервера. Уже сохранённые фотографии остаются в кабинете.'}); } };
          xhr.onerror = xhr.ontimeout = function () { reject({uncertain:true,error:'Соединение прервано. Повторите отправку или проверьте кабинет: сервер мог успеть сохранить файл.'}); };
          xhr.send(data);
        });
        item.done = true; update(item, 1, 'Сохранено: ' + item.file.name);
      }
      progress.value = 100; location.href = 'cabinet.php';
    } catch (result) {
      status.textContent = 'Загрузка остановлена. Сохранено ' + queue.filter(function (q) { return q.done; }).length + ' из ' + queue.length + '.';
      if (result.errors) Object.keys(result.errors).forEach(function (key) { error(result.errors[key], key); });
      error(result.error || 'Исправьте ошибку и повторите отправку. Уже сохранённые фотографии не будут загружены повторно.');
      if (item) item.message = result.uncertain ? 'Результат не подтверждён сервером' : 'Не сохранено — проверьте сообщение ниже';
      render();
      var errorBox = form.querySelector('[data-form-error]');
      errorBox.tabIndex = -1; errorBox.scrollIntoView({block:'nearest'}); errorBox.focus({preventScroll:true});
    } finally {
      uploading = false; form.removeAttribute('aria-busy'); controls.forEach(function (el, index) { el.disabled = previous[index]; });
    }
  });
})();
