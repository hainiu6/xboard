const menu = document.querySelector('#hn-menu');
const navigation = document.querySelector('#hn-navlinks');
const scenePanel = document.querySelector('.hn-page .scene-panel');

if (menu && navigation) {
  const nav = menu.closest('nav');
  function setMenuOpen(open) {
    navigation.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', String(open));
  }

  menu.addEventListener('click', () => setMenuOpen(menu.getAttribute('aria-expanded') !== 'true'));
  navigation.addEventListener('click', event => {
    if (event.target.closest('a')) setMenuOpen(false);
  });

  nav.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || menu.getAttribute('aria-expanded') !== 'true') return;
    setMenuOpen(false);
    menu.focus();
  });

  document.addEventListener('click', event => {
    if (menu.getAttribute('aria-expanded') === 'true' && !nav.contains(event.target)) {
      setMenuOpen(false);
    }
  });

  const sectionLinks = [...navigation.querySelectorAll('a[href^="#"]')].map(link => ({
    link, section: document.getElementById(link.hash.slice(1)),
  })).filter(item => item.section);
  let activeLink;
  let frame = 0;

  function updateCurrentSection() {
    frame = 0;
    const guide = Math.min(innerHeight * .36, 200);
    const atBottom = scrollY > 0 && scrollY + innerHeight >= document.documentElement.scrollHeight - 2;
    const current = atBottom
      ? sectionLinks.find(({ link }) => link.hash === location.hash) ?? sectionLinks.at(-1)
      : sectionLinks.find(({ section }) => {
          const { top, bottom } = section.getBoundingClientRect();
          return top <= guide && bottom > guide;
        });
    if (activeLink === current?.link) return;
    activeLink?.removeAttribute('aria-current');
    activeLink = current?.link;
    activeLink?.setAttribute('aria-current', 'location');
  }

  function scheduleSectionUpdate() {
    if (!frame) frame = requestAnimationFrame(updateCurrentSection);
  }

  window.addEventListener('scroll', scheduleSectionUpdate, { passive: true });
  window.addEventListener('resize', scheduleSectionUpdate);
  window.addEventListener('hashchange', scheduleSectionUpdate);
  scheduleSectionUpdate();
}

if (scenePanel) {
  const visual = scenePanel.closest('.visual');
  const summary = scenePanel.querySelector('#hn-scene-description');
  const destination = visual.querySelector('.scene-label');
  const lines = visual.querySelectorAll('.connection-line');
  const buttons = [...scenePanel.querySelectorAll('button[data-scene]')];
  scenePanel.hidden = false;

  scenePanel.addEventListener('click', event => {
    const choice = event.target.closest('button[data-scene]');
    if (!choice || choice.dataset.scene === visual.dataset.scene) return;
    visual.dataset.scene = choice.dataset.scene;
    summary.textContent = choice.dataset.summary;
    if (destination) destination.textContent = choice.textContent.trim();
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    for (const [index, line] of lines.entries()) {
      line.getAnimations().forEach(animation => animation.cancel());
      if (!reducedMotion) {
        line.animate([
          { opacity: .3, transform: 'scaleX(.22)' },
          { opacity: 1, transform: 'scaleX(1)' },
        ], { duration: 330, delay: index * 90, easing: 'ease-out' });
      }
    }
    for (const button of buttons) button.setAttribute('aria-pressed', String(button === choice));
  });
}
