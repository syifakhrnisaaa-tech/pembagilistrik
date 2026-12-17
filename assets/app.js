(() => {
  'use strict';

  let uid = 1000; // indeks unik untuk baris yang ditambah lewat JS
  const $ = (sel, root = document) => root.querySelector(sel);
  const tpl = (id) => $('#' + id).innerHTML;

  function addItem(container) {
    const html = tpl('tpl-item')
      .replaceAll('__P__', container.dataset.prefix)
      .replaceAll('__I__', String(++uid));
    container.insertAdjacentHTML('beforeend', html);
    const input = container.lastElementChild.querySelector('input');
    if (input) input.focus();
  }

  function addRoom() {
    const list = $('#rooms');
    list.insertAdjacentHTML('beforeend', tpl('tpl-room').replaceAll('__R__', String(++uid)));
    const room = list.lastElementChild;
    const input = room.querySelector('input');
    if (input) input.focus();
    room.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  async function copyText(selector, btn) {
    const text = $(selector).textContent;
    const original = btn.textContent;
    try {
      await navigator.clipboard.writeText(text);
    } catch (_) {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
    }
    btn.textContent = 'Tersalin ✓';
    setTimeout(() => { btn.textContent = original; }, 1800);
  }

  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-add],[data-remove],[data-copy]');
    if (!btn) return;

    if (btn.dataset.add === 'item') {
      addItem(btn.parentElement.querySelector(':scope > .items'));
    } else if (btn.dataset.add === 'room') {
      addRoom();
    } else if (btn.dataset.remove === 'item') {
      btn.closest('.item').remove();
    } else if (btn.dataset.remove === 'room') {
      if (document.querySelectorAll('#rooms .room').length <= 1) {
        alert('Minimal harus ada satu kamar.');
        return;
      }
      btn.closest('.room').remove();
    } else if (btn.dataset.copy) {
      copyText(btn.dataset.copy, btn);
    }
  });
})();
