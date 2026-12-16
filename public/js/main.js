// MultiTech POS - small site scripts (no libraries needed)

// Arabic pages (/ar/...): <html lang="ar" dir="rtl">. Texts shown to the visitor follow the page
// language; messages for the sales team (hidden form fields) stay in English.
const AR = document.documentElement.lang === 'ar';
const RTL = document.documentElement.dir === 'rtl';
// t('English', 'Arabic'): the text in the page's language
function t(en, ar) {
    return AR ? ar : en;
}

document.addEventListener('DOMContentLoaded', function () {
    // WhatsApp links: the HTML has the contact page as href and the chat link in data-href (Locale::whatsappLinks).
    // Also inside <template>s, which are copied into the page later.
    function setLinks(root) {
        root.querySelectorAll('a[data-href]').forEach(function (link) {
            link.href = link.dataset.href;
        });
        root.querySelectorAll('template').forEach(function (tpl) { setLinks(tpl.content); });
    }
    setLinks(document);

    var header = document.querySelector('[data-header]');
    var toggle = document.querySelector('.nav-toggle');

    // Shadow under the sticky header once the page is scrolled
    function onScroll() {
        if (header) {
            header.classList.toggle('is-scrolled', window.scrollY > 10);
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Drawer menu (tablet & phone)
    function setMenu(open) {
        document.body.classList.toggle('nav-open', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setMenu(!document.body.classList.contains('nav-open'));
        });
    }

    document.querySelectorAll('.nav-close, [data-nav-close]').forEach(function (el) {
        el.addEventListener('click', function () { setMenu(false); });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setMenu(false);
            document.querySelectorAll('.menu > li.is-open').forEach(function (li) { li.classList.remove('is-open'); });
        }
    });

    // Chevron buttons open / close a submenu (one at a time)
    document.querySelectorAll('.submenu-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var item = button.parentElement;
            var open = !item.classList.contains('is-open');
            document.querySelectorAll('.menu > li.is-open').forEach(function (li) { li.classList.remove('is-open'); });
            item.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    // Close an open desktop submenu when clicking elsewhere
    document.addEventListener('click', function (event) {
        if (!event.target.closest('.menu > li')) {
            document.querySelectorAll('.menu > li.is-open').forEach(function (li) { li.classList.remove('is-open'); });
        }
    });

    // Client logo slider: moves one logo every 5 seconds, pauses on hover
    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        var track = slider.querySelector('.logo-slider__track');
        var items = track.children;
        var index = 0;
        var paused = false;

        function visibleCount() {
            return Math.round(slider.clientWidth / items[0].offsetWidth) || 1;
        }

        function next() {
            if (paused) {
                return;
            }
            var max = items.length - visibleCount();
            index = index >= max ? 0 : index + 1;
            // right-to-left pages: the row starts on the right, so it moves the other way
            track.style.transform = 'translateX(' + ((RTL ? 1 : -1) * index * items[0].offsetWidth) + 'px)';
        }

        slider.addEventListener('mouseenter', function () { paused = true; });
        slider.addEventListener('mouseleave', function () { paused = false; });
        setInterval(next, 5000);
    });

    // Image carousel (one slide at a time, arrows + autoplay)
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        var track = carousel.querySelector('.slider__track');
        var count = track.children.length;
        var index = 0;

        function go(to) {
            index = (to + count) % count;
            track.style.transform = 'translateX(' + ((RTL ? 1 : -1) * index * 100) + '%)';
        }

        carousel.querySelector('.slider__prev').addEventListener('click', function () { go(index - 1); });
        carousel.querySelector('.slider__next').addEventListener('click', function () { go(index + 1); });
        setInterval(function () { go(index + 1); }, 5000);
    });

    // Tabs
    document.querySelectorAll('[data-tabs]').forEach(function (tabs) {
        var buttons = tabs.querySelectorAll('.tabs__tab');
        var panes = tabs.querySelectorAll('.tabs__pane');
        buttons.forEach(function (button, i) {
            button.addEventListener('click', function () {
                buttons.forEach(function (b) { b.classList.remove('is-active'); });
                panes.forEach(function (p) { p.classList.remove('is-active'); });
                button.classList.add('is-active');
                panes[i].classList.add('is-active');
            });
        });
    });

    // Conversion tracking: GTM gets dataLayer events, plain GA4 gets gtag events
    function track(name, params) {
        params = params || {};
        params.page_path = location.pathname;
        if (typeof window.gtag === 'function' && !window.google_tag_manager) {
            window.gtag('event', name, params);
        } else {
            window.dataLayer = window.dataLayer || [];
            params.event = name;
            window.dataLayer.push(params);
        }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[href]');
        if (!link) {
            return;
        }
        var href = link.getAttribute('href');
        var where = link.closest('header, footer, .mobile-cta, .whatsapp-float, section');
        var area = where ? (where.className.split(' ')[0] || where.tagName.toLowerCase()) : 'page';
        // phone / WhatsApp / email clicks and form submits: partials/lead-tracking.blade.php
        if (/\/contact\/?$|#hero-demo$/.test(href)) {
            track('click_demo', { link_location: area, link_text: link.textContent.trim() });
        }
    });

    var main = document.getElementById('content');

    // The "mid" widget waits in a <template>; put it after the steps section or the 2nd section.
    // This comes before the form code below because the widget can hold a form.
    var croMid = document.getElementById('cro-mid');
    if (croMid && main) {
        var homeSteps = document.querySelector('.home-section .steps');
        var anchor = document.querySelector('.svc-steps') ||
            (homeSteps && homeSteps.closest('section')) ||
            main.querySelectorAll(':scope > section.section')[1];
        if (anchor) {
            anchor.after(croMid.content.cloneNode(true));
        }
    }

    // Small storage helpers (storage can be blocked in private windows)
    function stored(area, key, value) {
        try {
            if (value === undefined) {
                return window[area].getItem(key);
            }
            window[area].setItem(key, value);
        } catch (e) {}
        return null;
    }

    // The page the visitor read before the contact page goes with the request
    var pageTopic = (function () {
        var h1 = document.querySelector('#content h1');
        return (h1 ? h1.textContent : document.title).replace(/\s+/g, ' ').trim();
    })();
    var onContact = /\/contact\/?$/.test(location.pathname);
    if (!onContact && !document.querySelector('.message-page')) {
        stored('sessionStorage', 'mtp_from', pageTopic + ' (' + location.pathname + ')');
    }

    document.querySelectorAll('form[action$="/request-demo"]').forEach(function (form) {
        var button = form.querySelector('button[type="submit"]');

        // Plain "Send" / "Submit" buttons say what the visitor gets
        if (button && /^(send|submit|إرسال)$/i.test(button.textContent.trim())) {
            button.innerHTML = t('Get My Free Demo', 'احصل على عرضك التجريبي المجاني') + ' <i class="fas fa-arrow-right"></i>';
        }
        if (button && form.classList.contains('form') && !form.querySelector('.form__note')) {
            var note = document.createElement('p');
            note.className = 'form__note';
            note.innerHTML = '<i class="fas fa-lock"></i> ' + t('Free &middot; No obligation &middot; We reply by phone or WhatsApp', 'مجاني &middot; دون أي التزام &middot; نرد عليك هاتفيًا أو عبر واتساب');
            button.after(note);
        }

        // Catch half-typed phone numbers before the form is sent
        var phone = form.querySelector('input[name="phone"]');
        if (phone) {
            phone.addEventListener('input', function () {
                var digits = phone.value.replace(/\D/g, '').length;
                phone.setCustomValidity(phone.value && digits < 7 ? t('Please enter your full phone number, e.g. +971 50 123 4567', 'يرجى إدخال رقم هاتفك كاملًا، مثل ‎+971 50 123 4567') : '');
            });
        }

        form.addEventListener('submit', function () {
            var message = form.querySelector('textarea[name="message"]');
            var from = stored('sessionStorage', 'mtp_from');
            var notes = stored('sessionStorage', 'mtp_notes');
            if (message && onContact && (from || notes)) {
                message.value = (message.value ? message.value + '\n\n' : '') +
                    (from ? 'Was reading: ' + from : '') + (notes ? '\n' + notes : '');
            }
            stored('localStorage', 'mtp_lead', Date.now());
            // one click, one lead
            if (button) {
                setTimeout(function () {
                    button.disabled = true;
                    button.classList.add('is-sending');
                    button.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> ' + t('Sending...', 'جارٍ الإرسال...');
                }, 0);
            }
        });
    });

    // Coming back with the browser's back button: buttons work again
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('button.is-sending').forEach(function (b) {
                b.disabled = false;
                b.classList.remove('is-sending');
                b.innerHTML = t('Send Again', 'إرسال مرة أخرى') + ' <i class="fas fa-arrow-right"></i>';
            });
        }
    });

    // "Call me back" card: opens 2.5 seconds after every page loads.
    // Not for people who already sent a form.
    var callback = document.getElementById('callback');
    if (callback && Date.now() - (+stored('localStorage', 'mtp_lead') || 0) > 30 * 864e5) {
        var cbForm = callback.querySelector('form');
        var cbMessage = cbForm.querySelector('input[name="message"]');
        var cbShown = false;
        if (pageTopic.length <= 42 && !document.querySelector('.home-hero')) {
            callback.querySelector('[data-callback-topic]').textContent = pageTopic;
        }
        cbForm.querySelector('input[name="service"]').value = pageTopic.slice(0, 95);
        cbMessage.value = 'Call back request from the page: ' + pageTopic + ' (' + location.pathname + ')';

        var showCallback = function () {
            // someone typing in another form: try again a little later
            var active = document.activeElement;
            if (active && active.closest('form') && !active.closest('#callback')) {
                setTimeout(showCallback, 2000);
                return;
            }
            var notes = stored('sessionStorage', 'mtp_notes');
            if (notes) {
                cbMessage.value += ' | ' + notes;
            }
            cbShown = true;
            callback.hidden = false;
            requestAnimationFrame(function () { callback.classList.add('is-open'); });
            document.body.classList.add('has-callback');
            track('callback_shown', { trigger: 'timer' });
        };
        var hideCallback = function () {
            callback.classList.remove('is-open');
            document.body.classList.remove('has-callback');
            setTimeout(function () { callback.hidden = true; }, 350);
        };
        setTimeout(showCallback, 2500);
        callback.querySelector('[data-callback-close]').addEventListener('click', hideCallback);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && cbShown) {
                hideCallback();
            }
        });
    }

    var heroForm = document.getElementById('hero-demo');

    // Inner pages: demo strip mid-page, reading progress, reveal / tilt hooks
    if (main && !document.querySelector('.home-hero')) {
        var template = document.getElementById('inline-cta');

        // Long landing pages: strip after the third content section
        var sections = main.querySelectorAll(':scope > section.section');
        if (template && document.querySelector('.page-hero--form') && sections.length >= 5) {
            var band = document.createElement('section');
            band.className = 'inline-cta-band';
            band.innerHTML = '<div class="wrap"></div>';
            band.firstChild.appendChild(template.content.cloneNode(true));
            sections[2].after(band);
        }

        // Blog posts: strip in the middle of the article + reading progress bar
        var headings = document.querySelectorAll('.post__content > h2');
        if (template && headings.length >= 4) {
            headings[Math.floor(headings.length / 2)].before(template.content.cloneNode(true));
        }

        var article = document.querySelector('.page-post .post');
        if (article) {
            var bar = document.createElement('div');
            bar.className = 'read-progress';
            bar.innerHTML = '<span></span>';
            document.body.appendChild(bar);
            var fill = bar.firstChild;
            var onRead = function () {
                var box = article.getBoundingClientRect();
                var done = Math.min(Math.max(-box.top / (box.height - innerHeight), 0), 1);
                fill.style.transform = 'scaleX(' + done + ')';
            };
            window.addEventListener('scroll', onRead, { passive: true });
            onRead();
        }

        main.querySelectorAll('.section .tag-wrap, .section .title, .section .card, .section .card-dark, .section .img-frame, .section .faq, .post-card, .post__header, .inline-cta').forEach(function (el) {
            if (el.matches('.title, .tag-wrap') && el.closest('.card, .card-dark')) {
                return;
            }
            el.setAttribute('data-reveal', '');
        });

        // Tilt only small cards (not big boxes or forms)
        main.querySelectorAll('.section .card, .section .card-dark').forEach(function (card) {
            if (!card.querySelector('form') && card.offsetWidth < 560) {
                card.setAttribute('data-tilt', '');
            }
        });
    }

    // ---- Interactive sections (partials/cro/*) ---------------------------------

    var aed = function (n) { return Math.round(n).toLocaleString('en-US'); };

    // What the visitor worked out goes with their demo request and WhatsApp message
    var heroMessage = heroForm ? heroForm.querySelector('input[name="message"]') : null;
    var heroMessageBase = heroMessage ? heroMessage.value : '';
    function remember(summary) {
        if (heroMessage) {
            heroMessage.value = heroMessageBase + ' | ' + summary.replace(/\n/g, ' · ');
        }
        stored('sessionStorage', 'mtp_notes', summary.replace(/\n/g, ' · '));
    }
    function waLink(widget, text) {
        return widget.getAttribute('data-wa') + encodeURIComponent(text);
    }
    // what the visitor sees for an option (the value itself stays in English for the sales team)
    function label(input) {
        return input.getAttribute('data-label') || input.value;
    }

    // "Email me this result" forms: keep the visitor's inputs so a failed submit can bring them back.
    // Returns the saved inputs when this form just failed validation.
    function resultFormState(form, key, getState) {
        form.addEventListener('submit', function () {
            stored('sessionStorage', key, JSON.stringify(getState()));
        });
        if (!form.classList.contains('is-failed')) {
            return null;
        }
        try {
            return JSON.parse(stored('sessionStorage', key));
        } catch (e) {
            return null;
        }
    }

    // Problem finder
    document.querySelectorAll('[data-cro="finder"]').forEach(function (finder) {
        var boxes = finder.querySelectorAll('input[type="checkbox"]');
        var list = finder.querySelector('.cro-finder__fixes');
        var found = finder.querySelector('.cro-finder__found');
        var empty = finder.querySelector('.cro-finder__empty');

        function update() {
            var picked = Array.prototype.filter.call(boxes, function (b) { return b.checked; });
            found.hidden = !picked.length;
            empty.hidden = !!picked.length;
            finder.querySelector('[data-count-out]').textContent = picked.length;
            list.innerHTML = '';
            picked.forEach(function (b) {
                var li = document.createElement('li');
                li.innerHTML = '<span class="cro-finder__problem"></span><i class="fas fa-arrow-right"></i><a></a>';
                li.firstChild.textContent = label(b);
                li.lastChild.textContent = b.getAttribute('data-fix');
                li.lastChild.href = b.getAttribute('data-link');
                list.appendChild(li);
            });
            var items = picked.map(function (b) { return '- ' + label(b); }).join('\n');
            var text = t('Hi MultiTech, these are the problems in my business:\n' + items + '\nCan you show me how MultiTech POS fixes them?',
                'مرحبًا MultiTech، هذه هي المشكلات التي تواجه نشاطي التجاري:\n' + items + '\nهل يمكنكم أن تُروني كيف يحلّها MultiTech POS؟');
            finder.querySelector('[data-wa-out]').href = waLink(finder, text);
            if (picked.length) {
                remember('Problems: ' + picked.map(function (b) { return b.value; }).join(', '));
            }
        }
        boxes.forEach(function (b) { b.addEventListener('change', update); });
        finder.querySelector('[data-clear]').addEventListener('click', function () {
            boxes.forEach(function (b) { b.checked = false; });
            update();
        });
        update();
    });

    // Setup builder
    document.querySelectorAll('[data-cro="builder"]').forEach(function (builder) {
        var panels = builder.querySelectorAll('.cro-builder__panel');
        var steps = builder.querySelectorAll('.cro-builder__steps li');
        var next = builder.querySelector('[data-next]');
        var back = builder.querySelector('[data-back]');
        var step = 0;

        function value(name, shown) {
            var el = builder.querySelector('input[name="' + name + '"]:checked');
            return el ? (shown ? label(el) : el.value) : '';
        }

        function summary() {
            var checked = builder.querySelectorAll('input[name="b_modules"]:checked');
            var modules = Array.prototype.map.call(checked, function (m) { return m.value; });
            // rows: English, for the sales team (the form message is read back after a failed submit)
            var rows = [['Business', value('b_type')], ['Branches', value('b_branches')], ['Counters', value('b_counters')], ['Modules', modules.join(', ') || 'Just the POS']];
            // shown: the same in the page's language, for the visitor and the WhatsApp message
            var shown = [
                [t('Business', 'النشاط التجاري'), value('b_type', true)],
                [t('Branches', 'الفروع'), value('b_branches', true)],
                [t('Counters', 'نقاط البيع'), value('b_counters', true)],
                [t('Modules', 'الوحدات'), Array.prototype.map.call(checked, label).join(t(', ', '، ')) || t('Just the POS', 'نظام نقاط البيع فقط')],
            ];
            var dl = builder.querySelector('.cro-builder__summary');
            dl.innerHTML = '';
            shown.forEach(function (r) {
                var dt = document.createElement('dt');
                var dd = document.createElement('dd');
                dt.textContent = r[0];
                dd.textContent = r[1];
                dl.appendChild(dt);
                dl.appendChild(dd);
            });
            var text = t('Hi MultiTech, I would like a price for this setup:\n', 'مرحبًا MultiTech، أرغب في معرفة سعر هذا الإعداد:\n') + shown.map(function (r) { return r[0] + ': ' + r[1]; }).join('\n');
            builder.querySelector('[data-wa-out]').href = waLink(builder, text);
            // the setup travels with the contact form in this step
            var form = builder.querySelector('.cro-builder__form');
            form.querySelector('input[name="service"]').value = 'Setup builder: ' + rows[0][1];
            form.querySelector('input[name="message"]').value = 'Price request from the setup builder\n' + rows.map(function (r) { return r[0] + ': ' + r[1]; }).join('\n');
            remember('Setup: ' + rows.map(function (r) { return r[0] + ' ' + r[1]; }).join('; '));
            track('setup_builder_done', { business: rows[0][1] });
        }

        function go(to) {
            step = to;
            panels.forEach(function (p, i) { p.hidden = i !== step; });
            steps.forEach(function (s, i) {
                s.classList.toggle('is-active', i === step);
                s.classList.toggle('is-done', i < step);
            });
            back.hidden = step === 0;
            next.hidden = step === panels.length - 1;
            if (step === panels.length - 1) {
                summary();
            }
        }

        next.addEventListener('click', function () { go(Math.min(step + 1, panels.length - 1)); });
        // back from a failed submit: reopen the contact step so the errors are visible
        if (builder.querySelector('.cro-builder__form .form__errors') && /setup builder/i.test(builder.getAttribute('data-old') || '')) {
            go(panels.length - 1);
        }
        back.addEventListener('click', function () { go(Math.max(step - 1, 0)); });
        steps.forEach(function (s, i) {
            s.addEventListener('click', function () {
                if (i <= step + 1) {
                    go(i);
                }
            });
        });
    });

    // Loss calculator
    var formulas = {
        percent_of_value: function (v) { return v[0] * v[1] / 100; },
        percent_of_monthly: function (v) { return v[0] * v[1] / 100 * 12; },
        noshow: function (v) { return v[0] * v[1] / 100 * v[2] * 52; },
        hours: function (v) { return v[0] * v[1] * v[2] * 48; },
    };
    document.querySelectorAll('[data-cro="calculator"]').forEach(function (calc) {
        var sliders = calc.querySelectorAll('input[type="range"]');
        var formula = formulas[calc.getAttribute('data-formula')];
        var totalEl = calc.querySelector('[data-total]');
        var emailForm = calc.querySelector('.cro-result-form');
        var shown = 0;
        var animation;

        function show(total) {
            cancelAnimationFrame(animation);
            var from = shown;
            var start = null;
            function frame(time) {
                start = start || time;
                var p = Math.min((time - start) / 500, 1);
                shown = from + (total - from) * (1 - Math.pow(1 - p, 3));
                totalEl.textContent = aed(shown);
                if (p < 1) {
                    animation = requestAnimationFrame(frame);
                }
            }
            animation = requestAnimationFrame(frame);
        }

        function update() {
            var values = Array.prototype.map.call(sliders, function (s) {
                var out = s.parentElement.querySelector('output');
                out.textContent = out.getAttribute('data-prefix') + Number(s.value).toLocaleString('en-US') + out.getAttribute('data-suffix');
                // coloured track up to the thumb
                s.style.setProperty('--fill', ((s.value - s.min) / (s.max - s.min) * 100) + '%');
                return Number(s.value);
            });
            var total = formula(values);
            show(total);
            calc.querySelector('[data-month]').textContent = aed(total / 12);
            var lines = Array.prototype.map.call(sliders, function (s) {
                return s.getAttribute('data-label') + ': ' + s.parentElement.querySelector('output').textContent;
            });
            var shownLines = Array.prototype.map.call(sliders, function (s) {
                return (s.getAttribute('data-label-local') || s.getAttribute('data-label')) + ': ' + s.parentElement.querySelector('output').textContent;
            });
            var text = t('Hi MultiTech, I used your calculator:\n' + shownLines.join('\n') + '\nResult: about AED ' + aed(total) + ' a year. How can MultiTech POS help me cut this?',
                'مرحبًا MultiTech، استخدمت الحاسبة على موقعكم:\n' + shownLines.join('\n') + '\nالنتيجة: نحو ' + aed(total) + ' درهم سنويًا. كيف يمكن لـ MultiTech POS مساعدتي على خفض ذلك؟');
            calc.querySelector('[data-wa-out]').href = waLink(calc, text);
            emailForm.querySelector('input[name="message"]').value = 'Please email this loss calculator result to the visitor\n' + lines.join('\n') + '\nResult: about AED ' + aed(total) + ' a year';
            remember('Calculator: ' + lines.join(', ') + ' = AED ' + aed(total) + '/year');
        }
        sliders.forEach(function (s) { s.addEventListener('input', update); });

        var saved = resultFormState(emailForm, 'mtp_calc', function () {
            return Array.prototype.map.call(sliders, function (s) { return s.value; });
        });
        if (saved) {
            sliders.forEach(function (s, i) { s.value = saved[i]; });
        }
        update();
        if (emailForm.classList.contains('is-failed')) {
            emailForm.scrollIntoView({ block: 'center' });
        }
    });

    // 30-second check
    document.querySelectorAll('[data-cro="quiz"]').forEach(function (quiz) {
        var questions = quiz.querySelectorAll('.cro-quiz__q');
        var dashes = quiz.querySelectorAll('.cro-quiz__progress span');
        var result = quiz.querySelector('.cro-quiz__result');
        var place = quiz.getAttribute('data-place');
        var placeEn = quiz.getAttribute('data-place-en') || place;
        var emailForm = quiz.querySelector('.cro-result-form');
        var answers = [];

        function show(i) {
            questions.forEach(function (q, n) { q.hidden = n !== i; });
            dashes.forEach(function (d, n) { d.classList.toggle('is-done', n < i); d.classList.toggle('is-active', n === i); });
            result.hidden = i < questions.length;
            quiz.querySelector('.cro-quiz__progress').hidden = i >= questions.length;
        }

        function finish() {
            var score = answers.filter(Boolean).length;
            var total = questions.length;
            var level = score <= 1 ? 0 : (score <= 2 ? 1 : 2);
            // English verdicts go to the sales team; the visitor sees them in the page's language
            var verdictsEn = [
                ['Your ' + placeEn + ' is in good shape', 'You have the basics covered. A short demo shows what you could add as you grow, like loyalty, more branches or online sales.'],
                ['A few things are holding you back', 'Some daily jobs still depend on manual work. That is usually where time and money slip away first.'],
                ['Your ' + placeEn + ' has outgrown its system', 'Most of what slows you down today is exactly what a modern POS takes care of. It is worth seeing it working on your own products.'],
            ][level];
            var verdicts = AR ? [
                [place + ' في وضع جيد', 'لديك الأساسيات. يوضح لك عرض تجريبي قصير ما يمكنك إضافته مع نمو عملك، مثل برامج الولاء أو فروع إضافية أو البيع عبر الإنترنت.'],
                ['هناك بعض الأمور التي تعيقك', 'لا تزال بعض المهام اليومية تعتمد على العمل اليدوي، وهنا عادةً يبدأ هدر الوقت والمال.'],
                [place + ' بحاجة إلى نظام أقوى', 'معظم ما يبطئك اليوم هو تحديدًا ما يتولاه نظام نقاط البيع الحديث. يستحق الأمر أن تراه يعمل على منتجاتك أنت.'],
            ][level] : verdictsEn;
            quiz.querySelector('[data-score]').textContent = score;
            quiz.querySelector('.cro-quiz__ring').style.setProperty('--score', score / total);
            quiz.querySelector('[data-verdict]').textContent = verdicts[0];
            quiz.querySelector('[data-advice]').textContent = verdicts[1];
            var yes = Array.prototype.filter.call(questions, function (q, n) { return answers[n]; });
            var issues = yes.map(function (q) { return '- ' + q.querySelector('.cro-quiz__text').textContent; });
            var issuesEn = yes.map(function (q) { return '- ' + (q.getAttribute('data-en') || q.querySelector('.cro-quiz__text').textContent); });
            var text = t('Hi MultiTech, I scored ' + score + '/' + total + ' on your 30-second check.' + (issues.length ? '\nThese apply to us:\n' + issues.join('\n') : '') + '\nCan you show me a demo?',
                'مرحبًا MultiTech، حصلت على ' + score + '/' + total + ' في اختبار الـ 30 ثانية على موقعكم.' + (issues.length ? '\nهذه النقاط تنطبق علينا:\n' + issues.join('\n') : '') + '\nهل يمكنكم تقديم عرض تجريبي لي؟');
            quiz.querySelector('[data-wa-out]').href = waLink(quiz, text);
            emailForm.querySelector('input[name="message"]').value = 'Please email this 30-second check result to the visitor\nScore: ' + score + '/' + total + '\nResult: ' + verdictsEn[0] + (issuesEn.length ? '\nThese apply to them:\n' + issuesEn.join('\n') : '');
            remember('30-second check: ' + score + '/' + total);
            track('quiz_done', { score: score });
            show(questions.length);
        }

        quiz.querySelectorAll('[data-answer]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var i = Number(btn.closest('.cro-quiz__q').getAttribute('data-q'));
                answers[i] = btn.getAttribute('data-answer') === '1';
                if (i + 1 < questions.length) {
                    show(i + 1);
                } else {
                    finish();
                }
            });
        });
        quiz.querySelector('[data-restart]').addEventListener('click', function () {
            answers = [];
            show(0);
        });
        show(0);

        var saved = resultFormState(emailForm, 'mtp_quiz', function () { return answers; });
        if (saved && saved.length === questions.length) {
            answers = saved;
            finish();
            emailForm.scrollIntoView({ block: 'center' });
        }
    });

    // Day timeline: arrow buttons scroll the track
    document.querySelectorAll('[data-cro="day"]').forEach(function (day) {
        var track = day.querySelector('.cro-day__track');
        // right-to-left pages start at the right edge: "next" scrolls towards the left
        var by = function (dir) { return function () { track.scrollBy({ left: (RTL ? -dir : dir) * track.clientWidth * .8, behavior: 'smooth' }); }; };
        day.querySelector('[data-day-prev]').addEventListener('click', by(-1));
        day.querySelector('[data-day-next]').addEventListener('click', by(1));
    });

    // Demo buttons jump to the banner form (when the page has one) and focus it
    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-focus-form], a.btn[href$="/contact/"]');
        if (!link || !heroForm) {
            return;
        }
        if (!link.hasAttribute('data-focus-form') && !/demo|quote|عرض|تجريبي|سعر/i.test(link.textContent)) {
            return;
        }
        var href = link.getAttribute('href');
        var target = href.charAt(0) === '#' ? document.querySelector(href) : heroForm;
        if (!target) {
            return;
        }
        event.preventDefault();
        // "Get a demo for my business" also picks that business in the form
        var business = link.getAttribute('data-business');
        var select = target.querySelector('select[name="service"]');
        if (business && select) {
            select.value = business;
        }
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var input = target.querySelector('input[name="name"]');
        if (input) {
            setTimeout(function () { input.focus({ preventScroll: true }); }, 450);
        }
        target.classList.remove('is-pulse');
        void target.offsetWidth;
        target.classList.add('is-pulse');
    });

    // Business picker (home page): tabs with arrow-key support
    document.querySelectorAll('[data-biz-picker]').forEach(function (picker) {
        var tabs = Array.prototype.slice.call(picker.querySelectorAll('[role="tab"]'));

        function select(tab, focus) {
            tabs.forEach(function (t) {
                var on = t === tab;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
            });
            if (focus) {
                tab.focus();
            }
            track('select_business', { business: tab.textContent.trim() });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(tab, false); });
            tab.addEventListener('keydown', function (event) {
                // right-to-left: the next tab is on the left
                var step = { ArrowRight: RTL ? -1 : 1, ArrowDown: 1, ArrowLeft: RTL ? 1 : -1, ArrowUp: -1 }[event.key];
                if (step) {
                    event.preventDefault();
                    select(tabs[(i + step + tabs.length) % tabs.length], true);
                }
            });
        });
    });

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Count numbers up (500+, 15+ ...) once they come into view
    function countUp(el) {
        var end = parseInt(el.getAttribute('data-count'), 10);
        var suffix = el.getAttribute('data-suffix') || '';
        var start = null;
        function frame(time) {
            start = start || time;
            var progress = Math.min((time - start) / 1400, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(end * eased) + suffix;
            if (progress < 1) {
                requestAnimationFrame(frame);
            }
        }
        requestAnimationFrame(frame);
    }

    // Fade / slide items in as they scroll into view (siblings one after another)
    var revealItems = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && !reduceMotion && revealItems.length) {
        document.documentElement.classList.add('js-reveal');
        revealItems.forEach(function (el) {
            // cards in the same grid come in one after another
            var group = el.parentElement ? (el.parentElement.closest('.cols, .post-grid, .solution-grid, .why-grid, .industry-grid, .steps, .plans, .reviews') || el.parentElement) : null;
            var siblings = group ? group.querySelectorAll('[data-reveal]') : [];
            var position = Array.prototype.indexOf.call(siblings, el);
            el.style.setProperty('--reveal-delay', Math.min(position, 8) * 80 + 'ms');
        });
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                entry.target.classList.add('is-visible');
                entry.target.querySelectorAll('[data-count]').forEach(countUp);
                observer.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: .12 });
        revealItems.forEach(function (el) { observer.observe(el); });
    }

    // Soft 3D tilt that follows the mouse (desktop only)
    if (!reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('[data-tilt]').forEach(function (card) {
            var max = card.classList.contains('hero-form') ? 4 : 7;
            card.addEventListener('mousemove', function (event) {
                var box = card.getBoundingClientRect();
                var x = (event.clientX - box.left) / box.width - .5;
                var y = (event.clientY - box.top) / box.height - .5;
                card.style.setProperty('--tilt-x', (-y * max).toFixed(2) + 'deg');
                card.style.setProperty('--tilt-y', (x * max).toFixed(2) + 'deg');
                card.style.setProperty('--glow-x', ((x + .5) * 100).toFixed(1) + '%');
                card.style.setProperty('--glow-y', ((y + .5) * 100).toFixed(1) + '%');
                card.classList.add('is-tilting');
            });
            card.addEventListener('mouseleave', function () {
                card.style.setProperty('--tilt-x', '0deg');
                card.style.setProperty('--tilt-y', '0deg');
                card.classList.remove('is-tilting');
            });
        });
    }
});
