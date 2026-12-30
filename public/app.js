for (const input of document.querySelectorAll('input[type=file]')) {
  const image = input.parentElement.querySelector('img');
  input.addEventListener('change', () => {
    if (image.src) URL.revokeObjectURL(image.src);
    image.hidden = !input.files.length;
    if (!image.hidden) image.src = URL.createObjectURL(input.files[0]);
  });
}
for (const field of document.querySelectorAll('.share')) {
  field.value = new URL(field.value, location.href).href;
  const button = field.parentElement.nextElementSibling;
  button.hidden = false;
  button.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(field.value); button.textContent = 'Copied'; }
    catch { field.select(); button.textContent = 'Select and copy link'; }
  });
}
const viewer = document.querySelector('.viewer');
if (viewer) {
  const toggle = document.querySelector('.switch');
  toggle.hidden = false;
  const panels = [...viewer.children];
  panels[0].classList.add('active');
  viewer.classList.add('enhanced');
  [...toggle.children].forEach((button, index, buttons) => {
    button.onclick = () => panels.forEach((panel, i) => {
      panel.classList.toggle('active', i === index);
      buttons[i].setAttribute('aria-pressed', String(i === index));
    });
  });
  const dialog = document.querySelector('dialog');
  dialog.querySelector('button').onclick = () => dialog.close();
  for (const link of viewer.querySelectorAll('.zoom')) {
    link.onclick = event => {
      event.preventDefault();
      dialog.querySelector('img').src = link.href;
      dialog.showModal();
    };
  }
}
