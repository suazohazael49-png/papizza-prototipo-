'use strict';
for (const link of document.querySelectorAll('[data-phone]')) {
  const reply = link.closest('.reply');
  const field = reply.querySelector('textarea');
  const copy = reply.querySelector('[data-copy-reply]');
  const status = reply.querySelector('[data-reply-status]');
  const canCopy = copy !== null && status !== null;
  const chat = `https://wa.me/${link.dataset.phone}`;

  function updateReply() {
    const prefilled = `${chat}?text=${encodeURIComponent(field.value.trim())}`;
    // Keep the request below common 8 KB URL limits without truncating the order.
    const tooLong = canCopy && prefilled.length > 7500;
    link.href = tooLong ? chat : prefilled;
    if (canCopy) {
      copy.hidden = status.hidden = !tooLong;
      status.textContent = tooLong ? 'Copiá el detalle y pegalo en WhatsApp.' : '';
    }
  }

  field.addEventListener('input', updateReply);
  if (canCopy) {
    copy.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(field.value.trim());
        status.textContent = 'Detalle copiado. Abrí WhatsApp y pegalo en el chat.';
      } catch {
        field.focus();
        field.select();
        status.textContent = 'Copiá el texto seleccionado y pegalo en WhatsApp.';
      }
    });
  }
  updateReply();
}
const addOption = document.getElementById('add-option');
if (addOption) {
  const list = addOption.parentElement.querySelector('.option-list');
  function updateButtons() {
    addOption.disabled = list.children.length >= 8;
    for (const remove of list.querySelectorAll('.remove-option')) remove.disabled = list.children.length <= 1;
  }
  addOption.addEventListener('click', () => {
    const row = list.firstElementChild.cloneNode(true);
    for (const input of row.querySelectorAll('input')) input.value = '';
    list.append(row);
    updateButtons();
    row.querySelector('input').focus();
  });
  list.addEventListener('click', event => {
    const remove = event.target.closest('.remove-option');
    if (!remove || list.children.length <= 1) return;
    remove.closest('.option-row').remove();
    updateButtons();
    addOption.focus();
  });
  updateButtons();
}
