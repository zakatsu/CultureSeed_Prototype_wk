document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.main-nav');
    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(open));
        });
    }

    document.querySelectorAll('textarea[maxlength]').forEach((textarea) => {
        const counter = document.querySelector(`[data-count-for="${textarea.id}"]`);
        const update = () => {
            if (counter) counter.textContent = String([...textarea.value].length);
        };
        textarea.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || '実行しますか？')) {
                event.preventDefault();
            }
        });
    });

    const fanForm = document.querySelector('[data-fan-form]');
    if (fanForm) {
        const artistInputs = [...fanForm.querySelectorAll('input[name="artist_ids[]"]')];
        const giveOptions = [...fanForm.querySelectorAll('[data-give-options] .give-option')];
        const updateFanForm = () => {
            const selected = new Set(artistInputs.filter((input) => input.checked).map((input) => input.value));
            giveOptions.forEach((label) => {
                const visible = selected.has(label.dataset.artistId);
                label.hidden = !visible;
                const input = label.querySelector('input');
                if (!visible && input?.checked) {
                    fanForm.querySelector('input[name="give_artist_id"][value="0"]').checked = true;
                }
            });
        };
        artistInputs.forEach((input) => input.addEventListener('change', updateFanForm));
        updateFanForm();
    }

    const youtubeInput = document.querySelector('[data-youtube-url]');
    const youtubePreview = document.querySelector('[data-youtube-preview]');
    if (youtubeInput && youtubePreview) {
        const youtubeId = (value) => {
            try {
                const url = new URL(value);
                if (url.hostname.replace('www.', '') === 'youtu.be') return url.pathname.split('/')[1] || null;
                if (url.pathname.startsWith('/shorts/')) return url.pathname.split('/')[2] || null;
                return url.searchParams.get('v');
            } catch (_) {
                return null;
            }
        };
        youtubeInput.addEventListener('change', () => {
            const id = youtubeId(youtubeInput.value);
            if (id && /^[A-Za-z0-9_-]{11}$/.test(id)) {
                youtubePreview.innerHTML = '';
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}`;
                iframe.title = 'YouTube動画プレビュー';
                iframe.allowFullscreen = true;
                youtubePreview.appendChild(iframe);
            }
        });
    }
});
