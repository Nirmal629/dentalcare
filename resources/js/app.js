import './bootstrap';

const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.primary-navigation');

if (menuButton && navigation) {
    const closeMenu = () => {
        menuButton.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Open navigation');
        navigation.classList.remove('is-open');
    };

    menuButton.addEventListener('click', () => {
        const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
        menuButton.classList.toggle('is-open', !isOpen);
        menuButton.setAttribute('aria-expanded', String(!isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
        navigation.classList.toggle('is-open', !isOpen);
    });

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });
}

const appointmentForm = document.querySelector('[data-whatsapp-url]');

if (appointmentForm) {
    appointmentForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const formData = new FormData(appointmentForm);
        const fields = [
            ['First name', formData.get('first_name')],
            ['Last name', formData.get('last_name')],
            ['Phone', formData.get('phone')],
            ['Email', formData.get('email')],
            ['Clinic', formData.get('clinic')],
            ['Concern', formData.get('concern')],
        ];
        const message = [
            'Hello, I would like to request an appointment.',
            ...fields
                .filter(([, value]) => typeof value === 'string' && value.trim() !== '')
                .map(([label, value]) => `${label}: ${value}`),
        ].join('\n');

        window.open(
            `${appointmentForm.dataset.whatsappUrl}?text=${encodeURIComponent(message)}`,
            '_blank',
            'noopener,noreferrer',
        );
    });
}

document.querySelectorAll('.comparison-range').forEach((range) => {
    const comparison = range.closest('.result-comparison');

    if (!comparison) {
        return;
    }

    const updateComparison = () => {
        comparison.style.setProperty('--split', `${range.value}%`);
    };

    range.addEventListener('input', updateComparison);
    updateComparison();
});

const storyGrid = document.querySelector('#patient-story-carousel');
const carouselDots = document.querySelector('.carousel-dots');
const previousButton = document.querySelector('[data-carousel-prev]');
const nextButton = document.querySelector('[data-carousel-next]');

if (storyGrid && carouselDots && previousButton && nextButton) {
    const storyCards = Array.from(storyGrid.querySelectorAll('.video-story-card'));
    let pageStarts = [];

    const getCurrentPage = () => {
        const currentIndex = storyCards.reduce((closest, card, index) => {
            const currentDistance = Math.abs(card.offsetLeft - storyCards[0].offsetLeft - storyGrid.scrollLeft);
            const closestDistance = Math.abs(storyCards[closest].offsetLeft - storyCards[0].offsetLeft - storyGrid.scrollLeft);

            return currentDistance < closestDistance ? index : closest;
        }, 0);

        return Math.max(0, pageStarts.findIndex((start, index) => {
            const end = pageStarts[index + 1] ?? storyCards.length;

            return currentIndex >= start && currentIndex < end;
        }));
    };

    const updateCarousel = () => {
        if (storyCards.length === 0) {
            previousButton.disabled = true;
            nextButton.disabled = true;
            carouselDots.replaceChildren();

            return;
        }

        const cardWidth = storyCards[0].getBoundingClientRect().width;
        const gap = Number.parseFloat(getComputedStyle(storyGrid).columnGap) || 0;
        const storiesPerPage = Math.max(1, Math.floor((storyGrid.clientWidth + gap) / (cardWidth + gap)));

        pageStarts = [];
        for (let index = 0; index < storyCards.length; index += storiesPerPage) {
            pageStarts.push(index);
        }

        carouselDots.replaceChildren(...pageStarts.map((start, pageIndex) => {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', `Show patient story page ${pageIndex + 1}`);
            dot.addEventListener('click', () => {
                storyGrid.scrollTo({
                    left: storyCards[start].offsetLeft - storyCards[0].offsetLeft,
                    behavior: 'smooth',
                });
            });

            return dot;
        }));

        const currentPage = getCurrentPage();
        const dots = Array.from(carouselDots.querySelectorAll('button'));

        dots.forEach((dot, index) => {
            dot.setAttribute('aria-current', String(index === currentPage));
        });

        previousButton.disabled = currentPage === 0;
        nextButton.disabled = currentPage === pageStarts.length - 1;
    };

    previousButton.addEventListener('click', () => {
        const pageIndex = getCurrentPage() - 1;
        const target = pageStarts[pageIndex];

        if (target !== undefined) {
            storyGrid.scrollTo({
                left: storyCards[target].offsetLeft - storyCards[0].offsetLeft,
                behavior: 'smooth',
            });
        }
    });

    nextButton.addEventListener('click', () => {
        const target = pageStarts[getCurrentPage() + 1];

        if (target !== undefined) {
            storyGrid.scrollTo({
                left: storyCards[target].offsetLeft - storyCards[0].offsetLeft,
                behavior: 'smooth',
            });
        }
    });

    storyGrid.addEventListener('scroll', updateCarousel, { passive: true });
    window.addEventListener('resize', updateCarousel);
    updateCarousel();
}
