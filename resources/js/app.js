document.addEventListener('DOMContentLoaded', function () {
    const lightbox = document.getElementById('image-lightbox');
    const stage = document.getElementById('lightbox-stage');
    const imgEl = document.getElementById('lightbox-img');
    const captionEl = document.getElementById('lightbox-caption');
    const zoomBtn = document.getElementById('lightbox-zoom-btn');
    const openTabLink = document.getElementById('lightbox-open-tab');
    const closeBtn = document.getElementById('lightbox-close');

    if (!lightbox || !stage || !imgEl || !captionEl || !zoomBtn || !openTabLink || !closeBtn) {
        return;
    }

    let isZoomed = false;

    function applyZoomState() {
        if (isZoomed) {
            imgEl.classList.remove('max-w-[94vw]', 'max-h-[82vh]', 'w-auto', 'h-auto', 'cursor-zoom-in');
            imgEl.classList.add('max-w-none', 'w-[170vw]', 'sm:w-[1350px]', 'max-h-none', 'cursor-zoom-out');
            stage.classList.remove('items-center', 'justify-center');
            stage.classList.add('items-start', 'justify-start', 'sm:justify-center');
            zoomBtn.textContent = 'Perkecil';
        } else {
            imgEl.classList.remove('max-w-none', 'w-[170vw]', 'sm:w-[1350px]', 'max-h-none', 'cursor-zoom-out');
            imgEl.classList.add('max-w-[94vw]', 'max-h-[82vh]', 'w-auto', 'h-auto', 'cursor-zoom-in');
            stage.classList.remove('items-start', 'justify-start', 'sm:justify-center');
            stage.classList.add('items-center', 'justify-center');
            zoomBtn.textContent = 'Perbesar Detail';
        }
    }

    function openLightbox(src, caption, isPhoto) {
        isZoomed = false;
        applyZoomState();

        imgEl.src = src;
        imgEl.alt = caption || 'Pratinjau gambar';
        captionEl.textContent = caption || 'Pratinjau Gambar';

        if (isPhoto) {
            openTabLink.href = src;
            openTabLink.classList.remove('hidden');
            openTabLink.classList.add('inline-flex');
        } else {
            openTabLink.removeAttribute('href');
            openTabLink.classList.add('hidden');
            openTabLink.classList.remove('inline-flex');
        }

        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeLightbox() {
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        imgEl.removeAttribute('src');
        isZoomed = false;
        applyZoomState();
    }

    function toggleZoom() {
        isZoomed = !isZoomed;
        applyZoomState();
    }

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-lightbox-trigger]');
        if (!trigger) {
            return;
        }

        event.preventDefault();

        const activeImg = trigger.querySelector('img:not(.hidden)');
        if (activeImg && (activeImg.currentSrc || activeImg.src)) {
            const caption = trigger.dataset.lightboxCaption || activeImg.alt || '';
            openLightbox(activeImg.currentSrc || activeImg.src, caption, true);
            return;
        }

        const activeSvg = trigger.querySelector('svg');
        if (activeSvg) {
            const serialized = new XMLSerializer().serializeToString(activeSvg);
            const svgDataUrl = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(serialized);
            const caption = trigger.dataset.lightboxCaption || activeSvg.getAttribute('aria-label') || '';
            openLightbox(svgDataUrl, caption, false);
        }
    });

    imgEl.addEventListener('click', toggleZoom);
    zoomBtn.addEventListener('click', toggleZoom);
    closeBtn.addEventListener('click', closeLightbox);

    stage.addEventListener('click', function (event) {
        if (event.target === stage) {
            closeLightbox();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !lightbox.classList.contains('hidden')) {
            closeLightbox();
        }
    });
});
