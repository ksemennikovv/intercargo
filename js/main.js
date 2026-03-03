// 4. Плавающий виджет связи
function initContactWidget() {
  const widget    = document.getElementById('contact-widget');
  const toggleBtn = document.getElementById('contact-widget-toggle');
  const links     = widget?.querySelectorAll('.contact-widget__link');

  if (!widget || !toggleBtn) return;

  toggleBtn.addEventListener('click', function () {
    widget.classList.toggle('active');
  });

  links?.forEach(link => {
    link.addEventListener('click', function () {
      setTimeout(() => widget.classList.remove('active'), 100);
    });
  });

  document.addEventListener('click', function (e) {
    if (!widget.contains(e.target)) {
      widget.classList.remove('active');
    }
  });
}

initContactWidget();

// 1. Скрытие header при скролле вниз, показ при скролле вверх
let lastScrollY = 0;
const header = document.querySelector('header');

window.addEventListener('scroll', () => {
  const currentScrollY = window.scrollY;
  if (currentScrollY > lastScrollY && currentScrollY > 80) {
    header.classList.add('header-hidden');    // translateY(-100%)
  } else {
    header.classList.remove('header-hidden');
  }
  lastScrollY = currentScrollY;
});

// 2. Бургер-меню
const burger   = document.querySelector('.burger-toggle');
const burgerMenu = document.getElementById('burger-menu');

burger.addEventListener('click', () => {
  burger.classList.toggle('open');
  burgerMenu.classList.toggle('open');
});

burgerMenu.querySelectorAll('.nav-link').forEach(link => {
  link.addEventListener('click', () => {
    burger.classList.remove('open');
    burgerMenu.classList.remove('open');
  });
});

document.addEventListener('click', e => {
  if (!burger.contains(e.target) && !burgerMenu.contains(e.target)) {
    burger.classList.remove('open');
    burgerMenu.classList.remove('open');
  }
});

// 3. Галерея — автосмена слайдов
(function () {
  const slides = document.querySelectorAll('.hero__slide');
  const dots   = document.querySelectorAll('.hero__dot');
  const btnPrev = document.querySelector('.hero__arrow--prev');
  const btnNext = document.querySelector('.hero__arrow--next');

  if (!slides.length) return;

  let current = 0;
  const INTERVAL = 4500; // мс между сменой слайдов

  function goTo(index) {
    slides[current].classList.remove('hero__slide--active');
    dots[current].classList.remove('hero__dot--active');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('hero__slide--active');
    dots[current].classList.add('hero__dot--active');
  }

  // автопрокрутка
  let timer = setInterval(() => goTo(current + 1), INTERVAL);

  function resetTimer() {
    clearInterval(timer);
    timer = setInterval(() => goTo(current + 1), INTERVAL);
  }

  // клик по точкам
  dots.forEach((dot, i) => {
    dot.addEventListener('click', () => { goTo(i); resetTimer(); });
  });

  // стрелки
  btnPrev.addEventListener('click', () => { goTo(current - 1); resetTimer(); });
  btnNext.addEventListener('click', () => { goTo(current + 1); resetTimer(); });

  // пауза при наведении на галерею
  const gallery = document.querySelector('.hero__gallery');
  gallery.addEventListener('mouseenter', () => clearInterval(timer));
  gallery.addEventListener('mouseleave', () => {
    timer = setInterval(() => goTo(current + 1), INTERVAL);
  });
}());
