import './bootstrap';

// Shared destructive-action guard used by every dashboard form.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
});

const brandLoader = document.querySelector('.brand-loader');
if (brandLoader) {
    const finishLoading = () => window.setTimeout(() => brandLoader.classList.add('is-ready'), 220);
    if (document.readyState === 'complete') finishLoading();
    else window.addEventListener('load', finishLoading, { once: true });
}

const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.primary-navigation');

if (menuButton && navigation) {
    const openMenuLabel = menuButton.dataset.openLabel;
    const closeMenuLabel = menuButton.dataset.closeLabel;
    const closeMenu = () => {
        menuButton.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', openMenuLabel);
        navigation.classList.remove('is-open');
    };

    menuButton.addEventListener('click', () => {
        const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
        menuButton.classList.toggle('is-open', !isOpen);
        menuButton.setAttribute('aria-expanded', String(!isOpen));
        menuButton.setAttribute('aria-label', isOpen ? openMenuLabel : closeMenuLabel);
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
        const isContactForm = appointmentForm.hasAttribute('data-contact-form');
        const fields = isContactForm
            ? [
                [appointmentForm.dataset.labelFullName, formData.get('full_name')],
                [appointmentForm.dataset.labelEmail, formData.get('email')],
                [appointmentForm.dataset.labelPhone, formData.get('phone')],
                [appointmentForm.dataset.labelMessage, formData.get('message')],
            ]
            : [
                [appointmentForm.dataset.labelFirstName, formData.get('first_name')],
                [appointmentForm.dataset.labelLastName, formData.get('last_name')],
                [appointmentForm.dataset.labelPhone, formData.get('phone')],
                [appointmentForm.dataset.labelEmail, formData.get('email')],
                [appointmentForm.dataset.labelClinic, formData.get('clinic')],
                [appointmentForm.dataset.labelConcern, formData.get('concern')],
            ];
        const message = [
            isContactForm
                ? appointmentForm.dataset.whatsappContactIntro
                : appointmentForm.dataset.whatsappAppointmentIntro,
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

const galleryCards = Array.from(document.querySelectorAll('[data-gallery-item]'));

if (galleryCards.length > 0) {
    document.querySelectorAll('[data-gallery-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            const category = button.dataset.galleryFilter;

            document.querySelectorAll('[data-gallery-filter]').forEach((filter) => {
                filter.setAttribute('aria-pressed', String(filter === button));
            });

            galleryCards.forEach((card) => {
                card.hidden = category !== 'all' && card.dataset.galleryItem !== category;
            });
        });
    });
}

const galleryLightbox = document.querySelector('[data-gallery-lightbox]');

if (galleryLightbox instanceof HTMLDialogElement) {
    const lightboxImage = galleryLightbox.querySelector('[data-gallery-lightbox-image]');
    const lightboxCaption = galleryLightbox.querySelector('[data-gallery-lightbox-caption]');

    document.querySelectorAll('[data-gallery-image]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (!galleryLightbox.showModal || !lightboxImage || !lightboxCaption) {
                return;
            }

            event.preventDefault();
            lightboxImage.src = link.href;
            lightboxImage.alt = link.dataset.galleryAlt || '';
            lightboxCaption.textContent = link.dataset.galleryAlt || '';
            galleryLightbox.showModal();
        });
    });
}

const blogCards = Array.from(document.querySelectorAll('[data-blog-card]'));

if (blogCards.length > 0) {
    const searchInput = document.querySelector('[data-blog-search]');
    const searchButton = document.querySelector('[data-blog-search-button]');
    const categoryButtons = Array.from(document.querySelectorAll('[data-blog-category]'));
    const emptyMessage = document.querySelector('[data-blog-empty]');
    let activeCategory = 'all';

    const updateBlogResults = () => {
        const searchTerm = searchInput instanceof HTMLInputElement ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        blogCards.forEach((card) => {
            const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
            const matchesSearch = !searchTerm || card.dataset.searchText.includes(searchTerm);
            const isVisible = matchesCategory && matchesSearch;

            card.hidden = !isVisible;
            visibleCount += Number(isVisible);
        });

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount > 0;
        }
    };

    searchInput?.addEventListener('input', updateBlogResults);
    searchButton?.addEventListener('click', updateBlogResults);

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeCategory = button.dataset.blogCategory || 'all';
            categoryButtons.forEach((categoryButton) => {
                categoryButton.setAttribute('aria-pressed', String(categoryButton === button));
            });
            updateBlogResults();
        });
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
        const maxScroll = storyGrid.scrollWidth - storyGrid.clientWidth;

        return maxScroll > 0 && pageStarts.length > 1
            ? Math.round((storyGrid.scrollLeft / maxScroll) * (pageStarts.length - 1))
            : 0;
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

        if (carouselDots.childElementCount !== pageStarts.length) {
            carouselDots.replaceChildren(...pageStarts.map((_, pageIndex) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.setAttribute('aria-label', carouselDots.dataset.pageLabelTemplate.replace('{page}', String(pageIndex + 1)));
                dot.addEventListener('click', () => {
                    const maxScroll = storyGrid.scrollWidth - storyGrid.clientWidth;

                    storyGrid.scrollTo({
                        left: pageStarts.length > 1 ? maxScroll * pageIndex / (pageStarts.length - 1) : 0,
                        behavior: 'smooth',
                    });
                });

                return dot;
            }));
        }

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

        if (pageIndex >= 0) {
            storyGrid.scrollTo({
                left: (storyGrid.scrollWidth - storyGrid.clientWidth) * pageIndex / (pageStarts.length - 1),
                behavior: 'smooth',
            });
        }
    });

    nextButton.addEventListener('click', () => {
        const pageIndex = getCurrentPage() + 1;

        if (pageStarts[pageIndex] !== undefined) {
            storyGrid.scrollTo({
                left: (storyGrid.scrollWidth - storyGrid.clientWidth) * pageIndex / (pageStarts.length - 1),
                behavior: 'smooth',
            });
        }
    });

    storyGrid.addEventListener('scroll', updateCarousel, { passive: true });
    window.addEventListener('resize', updateCarousel);
    updateCarousel();
}

const treatment = document.querySelector('#treatment');
if (treatment) {
    const details = document.querySelector('.finder a');
    const syncTreatment = () => { details.href = treatment.value; };
    treatment.addEventListener('change', syncTreatment);
    window.addEventListener('pageshow', syncTreatment);
}

const portrait = document.querySelector('.portrait');
if (portrait && matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches) {
    const tilt = amount => {
        portrait.style.setProperty('--turn', amount * 7 + 'deg');
        portrait.style.setProperty('--shift', amount * 12 + 'px');
    };
    portrait.addEventListener('pointermove', event => {
        const bounds = portrait.getBoundingClientRect();
        tilt(2 * (event.clientX - bounds.left) / bounds.width - 1);
    });
    portrait.addEventListener('pointerleave', () => tilt(0));
}

const beforeAfter = document.querySelector('.before-after-images');
const comparison = beforeAfter?.querySelector('input[type="range"]');
if (beforeAfter && comparison) {
    const updateComparison = () => {
        const amount = comparison.value;
        beforeAfter.style.setProperty('--comparison', `${amount}%`);
        beforeAfter.querySelector('img:nth-child(2)').style.clipPath = `inset(0 0 0 ${amount}%)`;
        beforeAfter.style.setProperty('--comparison-line', `${amount}%`);
    };
    comparison.addEventListener('input', updateComparison);
    updateComparison();
}

const finder = document.querySelector('.finder');
if (finder && 'IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
        document.body.classList.toggle('finder-visible', entry.isIntersecting);
    }).observe(finder);
}

const analyticsChoice = document.querySelector('.analytics-choice');
if (analyticsChoice && window.crypto?.randomUUID) {
    const consent = analyticsChoice.querySelector('input');
    const record = (kind) => {
        if (!consent.checked) return;
        fetch(analyticsChoice.dataset.endpoint, {
            method: 'POST', keepalive: true, referrerPolicy: 'no-referrer',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': analyticsChoice.dataset.token},
            body: JSON.stringify({event_id: crypto.randomUUID(), consent: true, kind}),
        }).catch(() => {});
    };
    analyticsChoice.hidden = false;
    try { consent.checked = localStorage.getItem('website-analytics') === 'yes'; } catch {}
    consent.addEventListener('change', () => {
        try { localStorage.setItem('website-analytics', consent.checked ? 'yes' : 'no'); } catch {}
        record('view');
    });
    document.addEventListener('click', event => {
        if (event.isTrusted && event.target.closest?.('a[href]')) record('click');
    });
    record('view');
}

document.querySelectorAll('[data-open-product]').forEach(trigger => {
    trigger.addEventListener('click', () => document.getElementById('product-' + trigger.dataset.openProduct).showModal());
});
document.querySelectorAll('[data-open-stock]').forEach(trigger => {
    trigger.addEventListener('click', () => document.getElementById('stock-' + trigger.dataset.openStock)?.showModal());
});
const purchaseDialog = document.getElementById('purchase-dialog');
document.querySelector('[data-open-purchase]')?.addEventListener('click', () => purchaseDialog?.showModal());
const countDialog = document.getElementById('count-dialog');
document.querySelector('[data-open-count]')?.addEventListener('click', () => countDialog?.showModal());
const wastageDialog = document.getElementById('wastage-dialog');
document.querySelector('[data-open-wastage]')?.addEventListener('click', () => wastageDialog?.showModal());
document.querySelectorAll('.desk-dialog [data-close]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog').close());
});
const patientDialog = document.getElementById('patient-create-dialog');
const patientOpen = document.querySelector('[data-open-patient]');
if (patientOpen && patientDialog) patientOpen.addEventListener('click', () => patientDialog.showModal());
patientDialog?.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => patientDialog.close()));
const saleDialog = document.getElementById('product-sale-dialog');
document.querySelector('[data-open-sale]')?.addEventListener('click', () => saleDialog?.showModal());
saleDialog?.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => saleDialog.close()));
const calendarDialog = document.getElementById('availability-calendar-dialog');
document.querySelector('[data-open-calendar]')?.addEventListener('click', () => calendarDialog?.showModal());
calendarDialog?.querySelector('[data-close-calendar]')?.addEventListener('click', () => calendarDialog.close());
const refundDialog = document.getElementById('refund-dialog');
document.querySelector('[data-open-refund]')?.addEventListener('click', () => refundDialog?.showModal());
refundDialog?.querySelectorAll('[data-close-refund]').forEach(button => button.addEventListener('click', () => refundDialog.close()));
document.querySelector('.desk-dialog[data-reopen]')?.showModal();
document.querySelectorAll('[data-editorial-open]').forEach(button => {
    button.addEventListener('click', () => document.getElementById(button.dataset.editorialOpen)?.showModal());
});
document.querySelector('[data-loyalty-settings]')?.addEventListener('click', () => document.getElementById('loyalty-settings-dialog')?.showModal());
document.querySelectorAll('[data-seo-dialog]').forEach(button => button.addEventListener('click', () => document.getElementById(button.dataset.seoDialog)?.showModal()));
document.querySelectorAll('.seo-dialog [data-close]').forEach(button => {
    if (button.textContent.trim()) button.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
});

document.querySelectorAll('.clinic-shell .dashboard-card form.workspace-form:not(.product-sale-form):not(.patient-modal-form)').forEach((form) => {
    if (form.closest('dialog') || form.dataset.modalReady) return;
    form.dataset.modalReady = '1';
    const dialog = document.createElement('dialog');
    dialog.className = 'desk-dialog auto-form-dialog';
    const title = form.closest('.dashboard-card')?.querySelector('h2')?.textContent?.trim() || 'Edit details';
    const heading = document.createElement('header');
    const label = document.createElement('strong');
    label.textContent = title;
    const close = document.createElement('button');
    close.type = 'button';
    close.dataset.close = '1';
    close.setAttribute('aria-label', 'Close');
    close.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
    close.title = 'Close';
    heading.append(label, close);
    const container = form.parentNode;
    container.insertBefore(dialog, form);
    dialog.append(heading, form);
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'desk-primary modal-form-trigger';
    trigger.textContent = 'Open ' + title.toLowerCase();
    container.insertBefore(trigger, dialog);
    trigger.addEventListener('click', () => dialog.showModal());
    close.addEventListener('click', () => dialog.close());
});
document.querySelector('[data-chart-period]')?.addEventListener('change', event => {
    document.querySelectorAll('[data-period]').forEach(chart => {
        chart.hidden = chart.dataset.period !== event.target.value;
    });
});

[['prescriptions', 'prescription'], ['treatments', 'treatment']].forEach(([field, singular]) => {
    document.querySelectorAll('[data-' + field + ']').forEach(list => {
        const rowSelector = '.' + singular + '-row';
        const renumber = () => list.querySelectorAll(rowSelector).forEach((row, index) => row.querySelectorAll('input').forEach(input => input.name = input.name.replace(new RegExp(field + '\\[\\d+\\]'), field + '[' + index + ']')));
        list.parentElement.querySelector('[data-add-' + singular + ']')?.addEventListener('click', () => {
            if (list.children.length >= 20) return;
            const row = list.firstElementChild.cloneNode(true);
            row.querySelectorAll('input').forEach(input => input.value = '');
            list.append(row); renumber();
        });
        list.addEventListener('click', event => { if (event.target.matches('[data-remove-' + singular + ']') && list.children.length > 1) { event.target.closest(rowSelector).remove(); renumber(); } });
    });
});
const slotDate = document.querySelector('[data-slot-date]');
const slotTime = document.querySelector('[data-slot-time]');
const slotFeedback = document.querySelector('[data-slot-feedback]');
const slotDoctor = document.querySelector('[data-slot-doctor]');
if (slotDate && slotTime && slotFeedback && slotDoctor) {
    let requestNumber = 0;
    const loadSlots = async (selectedTime = '') => {
        const currentRequest = ++requestNumber;
        const date = slotDate.value;
        slotFeedback.textContent = '';
        const doctor = slotDoctor.value;
        slotTime.replaceChildren(new Option(date && doctor ? 'Loading available times…' : 'Choose a doctor and date first', ''));
        if (!date || !doctor) return;
        try {
            const response = await fetch(slotDate.dataset.slotEndpoint + '?date=' + encodeURIComponent(date) + '&doctor_user_id=' + encodeURIComponent(doctor), {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('Slot request failed');
            const data = await response.json();
            if (!Array.isArray(data.slots) || data.slots.some(slot => typeof slot !== 'string' || !/^\d{2}:\d{2}$/.test(slot))) throw new Error('Invalid slot response');
            if (currentRequest !== requestNumber) return;
            slotTime.replaceChildren(new Option(data.slots.length ? 'Choose a time' : 'No times available', ''));
            data.slots.forEach(slot => slotTime.add(new Option(slot, slot)));
            if (data.slots.includes(selectedTime)) slotTime.value = selectedTime;
        } catch {
            if (currentRequest !== requestNumber) return;
            slotTime.replaceChildren(new Option('Unable to load times', ''));
            slotFeedback.textContent = 'Available times could not be loaded. Please choose the date again to retry.';
        }
    };
    slotDate.addEventListener('change', () => loadSlots());
    slotDoctor.addEventListener('change', () => loadSlots());
    if (slotDate.value && slotDoctor.value) loadSlots(slotTime.dataset.selectedTime);
}
const calendar = document.querySelector('[data-calendar]');
if (calendar) {
    let month = new Date();
    let requestId = 0;
    const title = document.querySelector('[data-calendar-title]');
    const render = async () => {
        const currentRequest = ++requestId;
        const start = new Date(month.getFullYear(), month.getMonth(), 1).toISOString().slice(0, 10);
        const end = new Date(month.getFullYear(), month.getMonth() + 1, 0).toISOString().slice(0, 10);
        calendar.textContent = 'Loading calendar...';
        try {
            const response = await fetch(calendar.dataset.endpoint + '?start=' + start + '&end=' + end, {credentials: 'same-origin'});
            if (!response.ok) throw new Error('Calendar request failed');
            const events = await response.json();
            if (currentRequest !== requestId) return;
            const byDay = events.reduce((days, event) => {
                (days[event.start.slice(0, 10)] ??= []).push(event);
                return days;
            }, {});
            calendar.replaceChildren();
            ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach(day => {
                const heading = document.createElement('div');
                heading.className = 'calendar-weekday';
                heading.textContent = day;
                calendar.append(heading);
            });
            const offset = new Date(month.getFullYear(), month.getMonth(), 1).getDay();
            for (let index = 0; index < offset; index++) {
                const empty = document.createElement('div');
                empty.className = 'calendar-day calendar-empty';
                calendar.append(empty);
            }
            const daysInMonth = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
            for (let day = 1; day <= daysInMonth; day++) {
                const date = month.getFullYear() + '-' + String(month.getMonth() + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                const cell = document.createElement('div');
                cell.className = 'calendar-day';
                const number = document.createElement('b');
                number.textContent = day;
                cell.append(number);
                (byDay[date] || []).forEach(event => {
                    const item = document.createElement('span');
                    item.className = event.className === 'calendar-available' ? 'calendar-available' : 'calendar-booked';
                    item.textContent = event.title;
                    cell.append(item);
                });
                calendar.append(cell);
            }
            if (title) title.textContent = month.toLocaleString(undefined, {month: 'long', year: 'numeric'});
        } catch (error) {
            if (currentRequest === requestId) calendar.textContent = 'Calendar could not load. Please try another month.';
        }
    };
    document.querySelector('[data-calendar-prev]')?.addEventListener('click', () => { month.setMonth(month.getMonth() - 1); render(); });
    document.querySelector('[data-calendar-next]')?.addEventListener('click', () => { month.setMonth(month.getMonth() + 1); render(); });
    calendar.addEventListener('calendar:refresh', render);
    render();
}

document.querySelectorAll('[data-bill-discount]').forEach(panel => {
    const form = panel.closest('form');
    const fields = form.elements;
    const update = () => {
        const gross = fields.product_id
            ? Number(fields.product_id.selectedOptions[0]?.dataset.price) * Number(fields.quantity.value)
            : Math.round(Number(fields.amount.value) * 100);
        const discount = Number(fields.discount_points.value) * Number(panel.dataset.rate);
        const subtotal = gross - discount;
        const total = subtotal + Math.floor((subtotal * Number(panel.dataset.tax) + 5000) / 10000);
        fields.cash_inr.required = discount > 0;
        panel.querySelector('output').textContent = total > 0 ? 'Cash due INR ' + (total / 100).toFixed(2) : '';
    };
    form.addEventListener('input', update);
    update();
});

document.querySelectorAll('.provider-tabs').forEach(nav => {
    const tabs = [...nav.querySelectorAll('a')];
    const scope = nav.closest('.provider-settings').querySelector('[name=provider]');
    const narrow = matchMedia('(max-width:1000px)');
    nav.setAttribute('role', 'tablist');
    const orient = () => nav.setAttribute('aria-orientation', narrow.matches ? 'horizontal' : 'vertical');
    orient();
    narrow.addEventListener('change', orient);
    function select(tab) {
        tabs.forEach(link => {
            const active = tab === link;
            const panel = document.getElementById(link.getAttribute('aria-controls'));
            panel.hidden = !active;
            panel.setAttribute('role', 'tabpanel');
            link.setAttribute('role', 'tab');
            link.setAttribute('aria-selected', String(active));
            link.toggleAttribute('aria-current', active);
            link.tabIndex = active ? 0 : -1;
        });
        const url = new URL(tab.href);
        scope.value = url.searchParams.get('provider');
        history.replaceState(history.state, '', url);
        if (narrow.matches) nav.scrollLeft = tab.offsetLeft - nav.offsetLeft - 12;
    }
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            select(tab);
        });
        tab.addEventListener('keydown', event => {
            const offsets = narrow.matches ? {ArrowLeft:-1,ArrowRight:1} : {ArrowUp:-1,ArrowDown:1};
            const index = {Home:0,End:tabs.length-1}[event.key] ?? (i + offsets[event.key] + tabs.length) % tabs.length;
            if (!tabs[index]) return;
            event.preventDefault();
            select(tabs[index]);
            tabs[index].focus();
        });
    });
    select(nav.querySelector('[aria-current]'));
});

document.querySelectorAll('.access-tabs').forEach(nav => {
    const links = [...nav.querySelectorAll('a')];
    const root = nav.closest('.access-settings');
    nav.setAttribute('role','tablist');
    function show(link) {
        links.forEach(item => {
            const active = item === link;
            item.setAttribute('role','tab');
            item.setAttribute('aria-selected',String(active));
            item.toggleAttribute('aria-current',active);
            item.tabIndex = active ? 0 : -1;
            const panel = root.querySelector('#'+item.getAttribute('aria-controls'));
            if (panel) {
                panel.hidden = !active;
                panel.setAttribute('role','tabpanel');
            }
        });
        history.replaceState(history.state,'',link.href);
    }
    links.forEach((link,i) => {
        link.addEventListener('click',event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            show(link);
        });
        link.addEventListener('keydown',event => {
            const index = {Home:0,End:links.length-1,ArrowLeft:(i+links.length-1)%links.length,ArrowRight:(i+1)%links.length}[event.key];
            if (index === undefined) return;
            event.preventDefault();
            show(links[index]); links[index].focus();
        });
    });
    show(nav.querySelector('[aria-current]'));
});

document.querySelectorAll('[data-edit-account]').forEach(button => {
    button.addEventListener('click', () => document.getElementById('edit-account-'+button.dataset.editAccount)?.showModal());
});
document.querySelectorAll('.access-edit-dialog').forEach(dialog => {
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
});
document.querySelector('.access-edit-dialog[data-account-reopen]')?.showModal();

document.querySelectorAll('[data-edit-role]').forEach(button=>button.addEventListener('click',()=>document.getElementById('edit-role-'+button.dataset.editRole)?.showModal()));

document.querySelectorAll('[data-clinic-edit]').forEach(button=>button.addEventListener('click',()=>document.getElementById('clinic-edit-'+button.dataset.clinicEdit)?.showModal()));

document.querySelector('[data-clinic-calendar-select]')?.addEventListener('change',event=>{ const calendar=document.querySelector('#clinic-panel-calendar [data-calendar]'); if(calendar){ calendar.dataset.endpoint=event.target.value; calendar.dispatchEvent(new Event('calendar:refresh')); } });
