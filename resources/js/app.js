// One submission per form: a double tap or Enter plus a click must not send it
// twice. On the login code form, a second copy of the request reached the
// server after the first had signed in and replaced the session, and signed the
// visitor out again.
document.addEventListener('submit', (event) => {
    const sending = event.target;
    if (sending.dataset.sending === '1') {
        event.preventDefault();
        return;
    }
    sending.dataset.sending = '1';
    sending.setAttribute('aria-busy', 'true');
    // Released after a while so a slow or failed page can be tried again.
    setTimeout(() => {
        delete sending.dataset.sending;
        sending.removeAttribute('aria-busy');
    }, 8000);
});

// Progressive enhancement for the application form; it also works without JavaScript.
const form = document.querySelector('form[data-autosave]');

if (form) {
    const status = document.querySelector('[data-autosave-status]');

    // Show a question only when the answer it depends on is chosen.
    const toggles = [...form.querySelectorAll('[data-show-when]')];
    const applyToggles = () => {
        for (const block of toggles) {
            const [name, value] = block.dataset.showWhen.split('=');
            const chosen = form.querySelector(`input[name="${name}"]:checked`);
            block.hidden = !chosen || chosen.value !== value;
        }
    };

    // Live word counters for the limited text answers.
    const counters = [...form.querySelectorAll('[data-word-limit]')];
    const updateCounters = () => {
        for (const field of counters) {
            const limit = Number(field.dataset.wordLimit);
            const words = field.value.trim() === '' ? 0 : field.value.trim().split(/\s+/u).length;
            const label = form.querySelector(`[data-word-count-for="${field.id}"]`);
            if (label) {
                label.textContent = `${words} من ${limit} كلمة`;
                label.classList.toggle('text-red-700', words > limit);
            }
        }
    };

    let timer;
    const autosave = () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const data = new FormData(form);
            data.delete('qualification_file');
            data.delete('cv_file');
            data.delete('action');
            try {
                const response = await fetch(form.dataset.autosave, {
                    method: 'POST',
                    body: data,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (status) {
                    status.textContent = response.ok ? 'حُفظت المسودة تلقائياً' : 'تحققي من الحقول المظللة ثم احفظي المسودة';
                }
            } catch {
                if (status) {
                    status.textContent = 'تعذّر الحفظ التلقائي، واحفظي المسودة يدوياً';
                }
            }
        }, 800);
    };

    form.addEventListener('change', (event) => {
        applyToggles();
        if (event.target.type !== 'file') {
            autosave();
        }
    });
    form.addEventListener('input', (event) => {
        updateCounters();
        if (event.target.tagName === 'TEXTAREA' || event.target.type === 'text' || event.target.type === 'number') {
            autosave();
        }
    });

    applyToggles();
    updateCounters();
}

// Pass test: save each answer as it is chosen, and a visible countdown.
// The server keeps the real deadline and refuses late answers.
const testForm = document.querySelector('form[data-test-form]');

if (testForm) {
    const status = document.querySelector('[data-autosave-status]');

    testForm.addEventListener('change', async (event) => {
        if (event.target.type !== 'radio') {
            return;
        }
        const data = new FormData();
        data.append('_token', testForm.querySelector('input[name="_token"]').value);
        data.append(event.target.name, event.target.value);
        try {
            const response = await fetch(testForm.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.status === 409) {
                window.location.reload();
                return;
            }
            if (status) {
                status.textContent = response.ok ? 'حُفظت الإجابة' : 'تعذّر الحفظ، واضغطي «حفظ الإجابات»';
            }
        } catch {
            if (status) {
                status.textContent = 'تعذّر الحفظ، واضغطي «حفظ الإجابات»';
            }
        }
    });

    const clock = document.querySelector('[data-countdown]');
    if (clock) {
        let left = Number(clock.dataset.countdown);
        let sent = false;
        const tick = () => {
            left = Math.max(0, left - 1);
            const minutes = String(Math.floor(left / 60)).padStart(2, '0');
            const seconds = String(left % 60).padStart(2, '0');
            clock.textContent = `${minutes}:${seconds}`;
            if (left === 0 && !sent) {
                sent = true;
                testForm.querySelector('[data-finish]').click();
            }
        };
        setInterval(tick, 1000);
    }
}

// Scroll reveal: blocks marked .reveal fade up, and section headings draw
// their gold rule, the first time they come into view. Without JavaScript, or
// without IntersectionObserver, everything simply shows.
const revealables = document.querySelectorAll('.reveal, .section-title');

if (revealables.length && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js');
    const show = (entries, observer) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        }
    };
    const blocks = new IntersectionObserver(show, { rootMargin: '0px 0px -10% 0px', threshold: 0.15 });

    // A heading draws its rule each time it is reached: once it is a quarter of
    // the way up the screen (so the drawing is seen), and it resets when it
    // has left the screen altogether.
    const drawRule = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                }
            }
        },
        { rootMargin: '0px 0px -25% 0px' },
    );
    const resetRule = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) {
                entry.target.classList.remove('is-visible');
            }
        }
    });

    for (const element of revealables) {
        if (element.classList.contains('section-title')) {
            drawRule.observe(element);
            resetRule.observe(element);
        } else {
            blocks.observe(element);
        }
    }
}

// Phone section menu: close it after choosing a section, on Escape, and on a
// tap outside, since <details> stays open on its own.
for (const menu of document.querySelectorAll('details[data-menu]')) {
    const close = () => menu.removeAttribute('open');

    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            close();
            menu.querySelector('summary').focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) {
            close();
        }
    });
}
