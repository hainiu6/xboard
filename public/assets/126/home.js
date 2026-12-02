const menu = document.querySelector('#hn-menu');
const navigation = document.querySelector('#hn-navlinks');

if (menu && navigation) {
  function setMenuOpen(open) {
    navigation.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', String(open));
  }

  menu.addEventListener('click', () => setMenuOpen(menu.getAttribute('aria-expanded') !== 'true'));
  navigation.addEventListener('click', event => {
    if (event.target.closest('a')) setMenuOpen(false);
  });

  menu.closest('nav').addEventListener('keydown', event => {
    if (event.key !== 'Escape' || menu.getAttribute('aria-expanded') !== 'true') return;
    setMenuOpen(false);
    menu.focus();
  });
}
