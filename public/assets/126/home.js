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
selectDevice(buttons[0]);

// Use the same geographic projection as the Natural Earth land map.
const mapCanvas = document.querySelector('.hn-map canvas');
const regionPicker = document.querySelector('.hn-regions');
const regionLabel = document.querySelector('.hn-network-selection');
const regions = { us: [-122, 38], jp: [140, 36], tw: [121, 24] };
const mapContext = mapCanvas.getContext('2d');

function drawRoutes(selected) {
  const { width, height } = mapCanvas;
  const origin = [width * .48, height * .89];
  mapContext.clearRect(0, 0, width, height);
  for (const [region, [longitude, latitude]] of Object.entries(regions)) {
    const x = (longitude + 180) * width / 360;
    const y = (83 - latitude) * height / 140;
    const active = region === selected;
    mapContext.strokeStyle = active ? '#3055d3' : '#779bcc';
    mapContext.lineWidth = active ? 6 : 3;
    mapContext.setLineDash(active ? [] : [6, 8]);
    mapContext.beginPath();
    mapContext.moveTo(...origin);
    mapContext.quadraticCurveTo((origin[0] + x) / 2, y - height * .27, x, y);
    mapContext.stroke();
    mapContext.beginPath();
    mapContext.arc(x, y, active ? 16 : 8, 0, Math.PI * 2);
    mapContext.fillStyle = active ? '#3055d3' : '#6686b6';
    mapContext.fill();
    if (active) {
      mapContext.beginPath();
      mapContext.arc(x, y, 6, 0, Math.PI * 2);
      mapContext.fillStyle = '#fff';
      mapContext.fill();
    }
  }
}

if (mapContext) {
  document.querySelector('.hn-map-origin').hidden = false;
  drawRoutes('jp');
  if (regionLabel) regionLabel.hidden = false;
  regionPicker.hidden = false;
  regionPicker.addEventListener('click', event => {
    const choice = event.target.closest('button[data-region]');
    if (!choice) return;
    for (const button of regionPicker.querySelectorAll('button')) {
      button.setAttribute('aria-pressed', String(button === choice));
    }
    if (regionLabel) regionLabel.textContent = `设备端 → ${choice.textContent.trim()}`;
    drawRoutes(choice.dataset.region);
  });
}
