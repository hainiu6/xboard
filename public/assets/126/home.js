const devices = document.querySelector('.hn-compatibility');
const controls = devices.querySelector('.hn-device-controls');
const buttons = [...controls.querySelectorAll('button')];
const guide = devices.querySelector('#hn-device-guide');
const hint = guide.querySelector('p');
let activeButton;

function selectDevice(nextButton) {
  activeButton = nextButton;
  buttons.forEach(button => button.setAttribute('aria-expanded', String(button === activeButton)));
  guide.hidden = !activeButton;
  if (activeButton) hint.textContent = activeButton.dataset.guide;
}

controls.addEventListener('click', event => {
  const button = event.target.closest('button');
  if (button) selectDevice(activeButton === button ? undefined : button);
});

devices.addEventListener('keydown', event => {
  if (event.key !== 'Escape' || !activeButton) return;
  activeButton.focus();
  selectDevice();
});

devices.querySelector('.hn-device-list').hidden = true;
controls.hidden = false;
