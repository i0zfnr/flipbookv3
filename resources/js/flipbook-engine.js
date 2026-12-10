import { PageFlip } from 'page-flip';
import * as pdfjsLib from 'pdfjs-dist/legacy/build/pdf.mjs';

pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@6.3.289/legacy/build/pdf.worker.min.mjs';

/**
 * Web Audio API synthesized realistic paper turn sound.
 * Subtle, calm, authentic paper friction without harsh clicks.
 */
class SoundEngine {
    constructor() {
        this.ctx = null;
        this.enabled = true;
    }

    init() {
        if (!this.ctx) {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (AudioContext) {
                this.ctx = new AudioContext();
            }
        }
    }

    playPageTurn() {
        if (!this.enabled) return;
        try {
            this.init();
            if (!this.ctx) return;
            if (this.ctx.state === 'suspended') {
                this.ctx.resume();
            }

            const duration = 0.22;
            const bufferSize = this.ctx.sampleRate * duration;
            const buffer = this.ctx.createBuffer(1, bufferSize, this.ctx.sampleRate);
            const output = buffer.getChannelData(0);

            for (let i = 0; i < bufferSize; i++) {
                output[i] = (Math.random() * 2 - 1) * 0.35;
            }

            const whiteNoise = this.ctx.createBufferSource();
            whiteNoise.buffer = buffer;

            const filter = this.ctx.createBiquadFilter();
            filter.type = 'bandpass';
            filter.frequency.setValueAtTime(1300, this.ctx.currentTime);
            filter.frequency.exponentialRampToValueAtTime(450, this.ctx.currentTime + duration);
            filter.Q.value = 1.8;

            const gain = this.ctx.createGain();
            gain.gain.setValueAtTime(0.01, this.ctx.currentTime);
            gain.gain.linearRampToValueAtTime(0.24, this.ctx.currentTime + 0.04);
            gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + duration);

            whiteNoise.connect(filter);
            filter.connect(gain);
            gain.connect(this.ctx.destination);

            whiteNoise.start();
        } catch (e) {
            // Audio context policy
        }
    }

    playSuccess() {
        if (!this.enabled) return;
        try {
            this.init();
            if (!this.ctx) return;
            if (this.ctx.state === 'suspended') this.ctx.resume();

            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(523.25, now);
            osc.frequency.exponentialRampToValueAtTime(659.25, now + 0.1);
            osc.frequency.exponentialRampToValueAtTime(783.99, now + 0.2);

            gain.gain.setValueAtTime(0.12, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start(now);
            osc.stop(now + 0.35);
        } catch (e) {}
    }

    playError() {
        if (!this.enabled) return;
        try {
            this.init();
            if (!this.ctx) return;
            if (this.ctx.state === 'suspended') this.ctx.resume();

            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = 'triangle';
            osc.frequency.setValueAtTime(320, now);
            osc.frequency.exponentialRampToValueAtTime(220, now + 0.2);

            gain.gain.setValueAtTime(0.1, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.25);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start(now);
            osc.stop(now + 0.25);
        } catch (e) {}
    }
}

export const sound = new SoundEngine();

/**
 * FlipHTML5 Authentic Digital Publication Engine (PDF.js + StPageFlip)
 * Provides centered single-page cover, realistic spine crease, floating chevrons,
 * scrubber synchronization, and multi-page rendering.
 */
export class PdfFlipbookReader {
    constructor(containerId, pdfUrl, options = {}) {
        this.container = document.getElementById(containerId);
        this.pdfUrl = pdfUrl;
        this.options = options;
        this.coverUrl = options.coverUrl || null;
        this.pdfDoc = null;
        this.pageFlip = null;
        this.totalPages = options.totalPages || 0;
        this.pageRatio = 1.414; // Default A4
        this.pageWidth = 480;
        this.pageHeight = 680;
        this.renderedPages = new Set();
        this.renderingQueue = new Set();
        this.zoomScale = 1.0;
        this.initialPage = this.getInitialPageFromUrl();
        this.toastTimer = null;
        this.init();
    }

    getInitialPageFromUrl() {
        const hashMatch = window.location.hash.match(/#p=(\d+)/);
        if (hashMatch) {
            return Math.max(1, parseInt(hashMatch[1], 10));
        }
        const urlParams = new URLSearchParams(window.location.search);
        const pageParam = urlParams.get('page');
        if (pageParam) {
            return Math.max(1, parseInt(pageParam, 10));
        }
        return 1;
    }

    updateUrlHash(pageNum) {
        history.replaceState(null, '', `#p=${pageNum}`);
    }

    async init() {
        if (!this.container || !this.pdfUrl) return;

        this.showLoading(true, 'Opening publication…');

        try {
            // Configure fast progressive loading with HTTP range requests
            const loadingTask = pdfjsLib.getDocument({
                url: this.pdfUrl,
                cMapUrl: 'https://cdn.jsdelivr.net/npm/pdfjs-dist/cmaps/',
                cMapPacked: true,
                enableXfa: false,
                rangeChunkSize: 131072, // 128KB chunks for rapid streaming
                disableAutoFetch: false,
                disableStream: false,
            });

            // Live download progress feedback
            loadingTask.onProgress = ({ loaded, total }) => {
                if (total > 0) {
                    const pct = Math.min(99, Math.round((loaded / total) * 100));
                    this.showLoading(true, `Loading publication… ${pct}%`);
                }
            };

            this.pdfDoc = await loadingTask.promise;
            this.originalTotalPages = this.pdfDoc.numPages;

            // Build reading order: each PDF page followed by its quiz pages (if any)
            this.pagePlan = [];
            for (let i = 1; i <= this.originalTotalPages; i++) {
                this.pagePlan.push({ type: 'pdf', pdfPage: i });
                (this.options.quizPages?.[i] || []).forEach((quiz) => {
                    this.pagePlan.push({ type: 'quiz', quiz, ref: i });
                });
            }
            this.totalPages = this.pagePlan.length;

            // Sample first page for proportions
            const firstPage = await this.pdfDoc.getPage(1);
            const vp = firstPage.getViewport({ scale: 1 });
            this.pageRatio = vp.height / vp.width;

            this.calculateDimensions();
            this.buildPageContainers();
            this.initPageFlip();

            // FAST FIRST PAINT: Render ONLY immediate visible spread first!
            if (this.initialPage === 1) {
                await this.renderPageToCanvas(1);
            } else {
                const left = this.initialPage % 2 === 0 ? this.initialPage : this.initialPage - 1;
                const right = left + 1;
                await Promise.all([
                    this.renderPageToCanvas(left),
                    right <= this.totalPages ? this.renderPageToCanvas(right) : Promise.resolve(),
                ]);
            }

            // IMMEDIATELY dismiss loading state so the user sees the book!
            this.showLoading(false);

            // Navigate to initial page if requested
            if (this.initialPage > 1) {
                setTimeout(() => {
                    this.pageFlip?.turnToPage(this.initialPage - 1);
                }, 50);
            } else {
                this.updateCentering(0);
                this.updatePageControls(1, 0);
            }

            // Build page thumbnails drawer in background
            this.initThumbnails();

            // Set up controls (floating arrows, scrubber, keyboard)
            this.initControls();
            this.initKeyboard();

            // Setup Resize Handler
            window.addEventListener('resize', () => this.handleResize());

            // Lazily preload adjacent pages in background idle time
            this.preloadAdjacentPages(this.initialPage);

        } catch (err) {
            console.error('Failed to load publication PDF:', err);
            const detail = err?.message || '';
            const errorMsg = detail ? `Unable to load the publication PDF document (${detail}). Please verify that storage:link was executed and the PDF exists.` : 'Unable to load the publication PDF document. Please verify the file or try again.';
            this.showError(errorMsg);
        }
    }

    calculateDimensions() {
        const isMobile = window.innerWidth < 768;
        const availableHeight = Math.max(380, window.innerHeight - (isMobile ? 105 : 120));
        const availableWidth = window.innerWidth;

        let width, height;

        if (isMobile) {
            // Mobile single-page view: maximize page width to fill screen comfortably
            const targetWidth = Math.min(availableWidth - 16, 540);
            const targetHeight = targetWidth * this.pageRatio;

            if (targetHeight > availableHeight) {
                height = availableHeight;
                width = height / this.pageRatio;
            } else {
                width = targetWidth;
                height = targetHeight;
            }
        } else {
            // Desktop / Tablet 2-page spread
            const maxHeight = Math.max(460, Math.min(availableHeight, 880));
            height = maxHeight * this.zoomScale;
            width = height / this.pageRatio;

            const maxSinglePageWidth = (availableWidth - 96) / 2;
            if (width > maxSinglePageWidth) {
                width = maxSinglePageWidth;
                height = width * this.pageRatio;
            }
        }

        this.pageWidth = Math.round(width);
        this.pageHeight = Math.round(height);
    }

    buildPageContainers() {
        this.container.innerHTML = '';

        this.pagePlan.forEach((entry, idx) => {
            const displayPage = idx + 1;
            if (entry.type === 'quiz') {
                const quizPage = this.buildQuizPage(entry.quiz, entry.ref, displayPage);
                this.container.appendChild(quizPage);
                this.renderedPages.add(displayPage);
                return;
            }

            const pageDiv = document.createElement('div');
            pageDiv.className = 'flip-page bg-white select-none overflow-hidden relative shadow-2xl';
            pageDiv.dataset.pageNumber = displayPage;
            pageDiv.dataset.pdfPage = entry.pdfPage;

            // Page 1 is hard cover, last page is hard back cover
            if (displayPage === 1 || displayPage === this.totalPages) {
                pageDiv.dataset.density = 'hard';
            } else {
                pageDiv.dataset.density = 'soft';
                // Add spine fold crease shading
                if (displayPage % 2 === 0) {
                    pageDiv.classList.add('spine-crease-left');
                } else {
                    pageDiv.classList.add('spine-crease-right');
                }
            }

            pageDiv.style.width = `${this.pageWidth}px`;
            pageDiv.style.height = `${this.pageHeight}px`;

            // Canvas
            const canvas = document.createElement('canvas');
            canvas.className = 'pdf-canvas block w-full h-full';
            canvas.id = `pdf-page-${displayPage}`;
            pageDiv.appendChild(canvas);

            // Skeleton loader / Cover instant preview
            const skeleton = document.createElement('div');
            skeleton.className = 'page-skeleton absolute inset-0 bg-[#2b2b2b] flex flex-col items-center justify-center text-xs text-neutral-400 font-medium gap-2';

            if (entry.pdfPage === 1 && this.coverUrl) {
                skeleton.innerHTML = `
                    <img src="${this.coverUrl}" class="w-full h-full object-cover" alt="Cover Preview" />
                `;
            } else {
                skeleton.innerHTML = `
                    <div class="w-5 h-5 border-2 border-white/20 border-t-blue-500 rounded-full animate-spin"></div>
                    <span class="text-[11px] text-neutral-400">Page ${displayPage}</span>
                `;
            }
            pageDiv.appendChild(skeleton);

            this.container.appendChild(pageDiv);
        });
    }

    buildQuizPage(quiz, refPage, displayPage) {
        const pageDiv = document.createElement('div');
        pageDiv.className = 'flip-page bg-neutral-950 select-none overflow-hidden relative shadow-2xl';
        pageDiv.dataset.pageNumber = displayPage;
        pageDiv.dataset.quiz = '1';
        pageDiv.dataset.density = 'soft';
        pageDiv.style.width = `${this.pageWidth}px`;
        pageDiv.style.height = `${this.pageHeight}px`;

        const wrap = document.createElement('div');
        wrap.className = 'absolute inset-0 flex flex-col justify-center gap-3 p-5 sm:p-7 overflow-y-auto';
        // stf__item repaints the page element white and resets its inline style; paint the inner wrapper instead
        wrap.style.backgroundColor = '#0a0a0a';

        const card = document.createElement('div');
        card.className = 'w-full max-w-md mx-auto text-left';

        const label = document.createElement('span');
        label.className = 'block text-[11px] sm:text-xs font-bold uppercase tracking-wider text-blue-400 mb-2';
        label.textContent = `Quick Check · Page ${refPage}`;

        const text = document.createElement('p');
        text.className = 'text-sm sm:text-base font-semibold text-white leading-snug mb-3';
        text.textContent = quiz.question;

        const opts = document.createElement('div');
        opts.className = 'space-y-2';
        const baseOptionClass = 'page-quiz-option w-full text-left px-3 py-2.5 rounded-lg border border-[#475569] bg-[#1e293b]/70 text-xs sm:text-sm text-[#cbd5e1] transition-colors cursor-pointer';
        const correctClass = 'page-quiz-option w-full text-left px-3 py-2.5 rounded-lg border border-[#059669] bg-[#059669]/20 text-xs sm:text-sm text-[#34d399] transition-colors cursor-pointer';
        const wrongClass = 'page-quiz-option w-full text-left px-3 py-2.5 rounded-lg border border-[#dc2626] bg-[#dc2626]/20 text-xs sm:text-sm text-[#fecaca] transition-colors cursor-pointer';
        Object.entries(quiz.options || {}).forEach(([key, value]) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = baseOptionClass;
            btn.dataset.key = key;
            btn.textContent = `${key}. ${value}`;
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                opts.querySelectorAll('.page-quiz-option').forEach(b => { b.className = baseOptionClass; });
                const isCorrect = key === quiz.correct_answer;
                btn.className = isCorrect ? correctClass : wrongClass;
                if (!isCorrect && quiz.correct_answer) {
                    const correctBtn = opts.querySelector(`[data-key="${CSS.escape(quiz.correct_answer)}"]`);
                    if (correctBtn) correctBtn.className = correctClass;
                }
                if (quiz.explanation) {
                    feedback.textContent = (isCorrect ? 'Correct. ' : 'Not quite. ') + quiz.explanation;
                    feedback.className = `mt-3 text-xs sm:text-sm leading-relaxed ${isCorrect ? 'text-emerald-300' : 'text-amber-200'}`;
                }
            });
            opts.appendChild(btn);
        });

        const feedback = document.createElement('p');
        feedback.className = 'hidden mt-3 text-xs sm:text-sm text-neutral-300 leading-relaxed';

        card.append(label, text, opts, feedback);
        wrap.appendChild(card);
        // Keep quiz interaction from triggering page flips (capture + bubble)
        ['pointerdown', 'pointerup', 'mousedown', 'mouseup', 'touchstart', 'touchend', 'click'].forEach(evt => {
            wrap.addEventListener(evt, (e) => e.stopPropagation());
        });
        pageDiv.appendChild(wrap);

        return pageDiv;
    }

    initPageFlip() {
        this.pageFlip = new PageFlip(this.container, {
            width: this.pageWidth,
            height: this.pageHeight,
            size: 'fixed',
            minWidth: 240,
            maxWidth: 1200,
            minHeight: 340,
            maxHeight: 1400,
            maxShadowOpacity: 0.45,
            showCover: true,
            mobileScrollSupport: true,
            flippingTime: 500,
            usePortrait: true,
            startPage: 0,
            drawShadow: true,
            clickEventForward: true,
            swipeDistance: 25,
        });

        const pages = this.container.querySelectorAll('.flip-page');
        this.pageFlip.loadFromHTML(pages);

        this.pageFlip.on('flip', (e) => {
            sound.playPageTurn();
            const currentZeroIdx = e.data;
            const currentDisplayPage = currentZeroIdx + 1;

            this.updateUrlHash(currentDisplayPage);
            this.updateCentering(currentZeroIdx);
            this.updatePageControls(currentDisplayPage, currentZeroIdx);
            this.preloadAdjacentPages(currentDisplayPage);
            this.highlightActiveThumbnail(currentDisplayPage);

            if (this.options.onPageChange) {
                this.options.onPageChange(currentDisplayPage, this.totalPages);
            }
        });
    }

    /**
     * FlipHTML5 Cover Centering Logic
     * Dynamically shifts the StPageFlip container horizontally so Page 1 (Front Cover)
     * and the Back Cover are perfectly centered on the screen instead of being offset.
     */
    updateCentering(zeroIdx) {
        if (!this.container) return;

        // In portrait mode (e.g. mobile), single page is already centered
        const isPortrait = window.innerWidth < 768 || (this.pageFlip && typeof this.pageFlip.getOrientation === 'function' && this.pageFlip.getOrientation() === 'portrait');
        if (isPortrait) {
            this.container.style.transform = 'translateX(0px)';
            return;
        }

        const isFrontCover = (zeroIdx === 0);
        const isBackCover = (zeroIdx === this.totalPages - 1 && this.totalPages % 2 === 0);

        if (isFrontCover) {
            // Front cover is on the right side of spread: shift left by half page width to center it
            this.container.style.transform = `translateX(-${this.pageWidth / 2}px)`;
        } else if (isBackCover) {
            // Back cover is on the left side of spread: shift right by half page width to center it
            this.container.style.transform = `translateX(${this.pageWidth / 2}px)`;
        } else {
            // Open 2-page spread is naturally centered
            this.container.style.transform = 'translateX(0px)';
        }
    }

    async renderPageToCanvas(pageNumber) {
        if (pageNumber < 1 || pageNumber > this.totalPages) return;

        const entry = this.pagePlan?.[pageNumber - 1];
        if (!entry || entry.type === 'quiz') {
            this.renderedPages.add(pageNumber);
            return;
        }
        if (this.renderedPages.has(pageNumber) || this.renderingQueue.has(pageNumber)) return;

        this.renderingQueue.add(pageNumber);

        try {
            const page = await this.pdfDoc.getPage(entry.pdfPage);
            const canvas = document.getElementById(`pdf-page-${pageNumber}`);
            if (!canvas) {
                this.renderingQueue.delete(pageNumber);
                return;
            }

            const ctx = canvas.getContext('2d', { alpha: false });
            const dpr = window.devicePixelRatio || 1;

            // Target crisp HD scale capped at 1.5x DPR for speed and lower memory
            const unscaledViewport = page.getViewport({ scale: 1 });
            const scale = (this.pageHeight / unscaledViewport.height) * Math.min(dpr, 1.5);
            const viewport = page.getViewport({ scale });

            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);
            canvas.style.width = '100%';
            canvas.style.height = '100%';

            await page.render({
                canvasContext: ctx,
                viewport: viewport,
                intent: 'display',
            }).promise;

            this.renderedPages.add(pageNumber);
            this.renderingQueue.delete(pageNumber);

            // Hide skeleton loader once rendered
            const skeleton = canvas.parentElement.querySelector('.page-skeleton');
            if (skeleton) {
                skeleton.style.display = 'none';
            }
        } catch (e) {
            console.warn(`Render error on page ${pageNumber}:`, e);
            this.renderingQueue.delete(pageNumber);
        }
    }

    preloadAdjacentPages(currentPage) {
        // Preload nearby pages in priority order (next spread, then previous spread)
        // Landing page first: jumps can skip the left spread page, leaving its skeleton spinning
        const pagesToPreload = [
            currentPage,
            currentPage - 1,
            currentPage + 1,
            currentPage + 2,
            currentPage + 3,
            currentPage + 4,
            currentPage - 2,
        ].filter(p => p >= 1 && p <= this.totalPages && !this.renderedPages.has(p) && !this.renderingQueue.has(p));

        let index = 0;
        const processNext = () => {
            if (index >= pagesToPreload.length) return;
            const p = pagesToPreload[index++];
            if (!this.renderedPages.has(p) && !this.renderingQueue.has(p)) {
                this.renderPageToCanvas(p).then(() => {
                    if ('requestIdleCallback' in window) {
                        window.requestIdleCallback(() => processNext(), { timeout: 300 });
                    } else {
                        setTimeout(processNext, 80);
                    }
                });
            } else {
                processNext();
            }
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(() => processNext(), { timeout: 300 });
        } else {
            setTimeout(processNext, 80);
        }
    }

    renderSpread(pageNumber) {
        this.preloadAdjacentPages(pageNumber);
    }

    /**
     * Compute FlipHTML5 page spread label (e.g. '1/14' or '2-3/14')
     */
    getPageSpreadLabel(pageNumber, zeroIdx) {
        const isPortrait = window.innerWidth < 768 || (this.pageFlip && typeof this.pageFlip.getOrientation === 'function' && this.pageFlip.getOrientation() === 'portrait');
        if (isPortrait || zeroIdx === 0) {
            return `${pageNumber}/${this.totalPages}`;
        }

        // Two-page spread
        const leftPage = zeroIdx % 2 === 1 ? zeroIdx + 1 : zeroIdx;
        const rightPage = leftPage + 1;

        if (rightPage <= this.totalPages) {
            return `${leftPage}-${rightPage}/${this.totalPages}`;
        } else {
            return `${leftPage}/${this.totalPages}`;
        }
    }

    updatePageControls(pageNumber, zeroIdx) {
        if (zeroIdx === undefined) {
            zeroIdx = pageNumber - 1;
        }

        // Update FlipHTML5 bottom bar indicator
        const labelEl = document.getElementById('flip-page-label');
        if (labelEl) {
            labelEl.textContent = this.getPageSpreadLabel(pageNumber, zeroIdx);
        }

        // Update range scrubber
        const scrubber = document.getElementById('flip-scrubber');
        if (scrubber) {
            scrubber.max = this.totalPages;
            scrubber.value = pageNumber;
        }
    }

    initControls() {
        // Floating Left Arrow
        const btnPrev = document.getElementById('floating-btn-prev');
        if (btnPrev) {
            btnPrev.addEventListener('click', () => {
                const currentIdx = this.pageFlip ? this.pageFlip.getCurrentPageIndex() : 0;
                if (currentIdx === 0) {
                    this.showToast('This is the first page.');
                } else {
                    this.flipPrev();
                }
            });
        }

        // Floating Right Arrow
        const btnNext = document.getElementById('floating-btn-next');
        if (btnNext) {
            btnNext.addEventListener('click', () => {
                const currentIdx = this.pageFlip ? this.pageFlip.getCurrentPageIndex() : 0;
                if (currentIdx >= this.totalPages - 1) {
                    this.showToast('This is the last page.');
                } else {
                    this.flipNext();
                }
            });
        }

        // Bottom Scrubber Range Slider
        const scrubber = document.getElementById('flip-scrubber');
        if (scrubber) {
            scrubber.addEventListener('input', (e) => {
                const targetPage = parseInt(e.target.value, 10);
                this.goToPage(targetPage);
            });
        }
    }

    showToast(message) {
        let toast = document.getElementById('flip-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'flip-toast';
            toast.className = 'flip-toast';
            const stage = document.getElementById('reader-stage-container') || document.body;
            stage.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 2200);
    }

    initThumbnails() {
        const drawer = document.getElementById('thumbnails-list');
        if (!drawer) return;

        drawer.innerHTML = '';

        for (let i = 1; i <= this.totalPages; i++) {
            const item = document.createElement('button');
            item.className = 'thumb-item p-1.5 rounded-lg border border-neutral-700 bg-neutral-800/90 hover:border-blue-500 hover:bg-neutral-700/80 transition-all text-left group';
            item.id = `thumb-btn-${i}`;
            item.dataset.page = i;

            item.innerHTML = `
                <div class="aspect-[3/4] bg-neutral-900 rounded border border-neutral-700/60 flex items-center justify-center text-xs text-neutral-400 font-semibold mb-1 relative overflow-hidden group-hover:text-white">
                    <span>${i}</span>
                </div>
                <div class="text-[10px] text-neutral-400 text-center font-medium group-hover:text-neutral-200">P. ${i}</div>
            `;

            item.addEventListener('click', () => {
                this.goToPage(i);
                document.getElementById('thumbnails-modal')?.classList.add('hidden');
            });

            drawer.appendChild(item);
        }

        this.highlightActiveThumbnail(this.initialPage);
    }

    highlightActiveThumbnail(pageNum) {
        document.querySelectorAll('.thumb-item').forEach(el => {
            el.classList.remove('ring-2', 'ring-blue-500', 'border-blue-500');
        });
        const active = document.getElementById(`thumb-btn-${pageNum}`);
        if (active) {
            active.classList.add('ring-2', 'ring-blue-500', 'border-blue-500');
            active.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }

    initKeyboard() {
        window.addEventListener('keydown', (e) => {
            // Ignore if typing in inputs
            if (['input', 'textarea', 'select'].includes(document.activeElement?.tagName?.toLowerCase())) {
                return;
            }

            if (e.key === 'ArrowRight' || e.key === 'PageDown') {
                const currentIdx = this.pageFlip ? this.pageFlip.getCurrentPageIndex() : 0;
                if (currentIdx >= this.totalPages - 1) {
                    this.showToast('This is the last page.');
                } else {
                    this.flipNext();
                }
            } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                const currentIdx = this.pageFlip ? this.pageFlip.getCurrentPageIndex() : 0;
                if (currentIdx === 0) {
                    this.showToast('This is the first page.');
                } else {
                    this.flipPrev();
                }
            } else if (e.key === 'Escape') {
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                }
                document.getElementById('thumbnails-modal')?.classList.add('hidden');
                document.getElementById('ai-study-drawer')?.classList.add('translate-x-full');
            }
        });
    }

    handleResize() {
        clearTimeout(this.resizeTimer);
        this.resizeTimer = setTimeout(() => {
            const oldWidth = this.pageWidth;
            const oldHeight = this.pageHeight;
            this.calculateDimensions();

            if (Math.abs(oldWidth - this.pageWidth) > 4 || Math.abs(oldHeight - this.pageHeight) > 4) {
                const pages = this.container.querySelectorAll('.flip-page');
                pages.forEach(p => {
                    p.style.width = `${this.pageWidth}px`;
                    p.style.height = `${this.pageHeight}px`;
                });

                this.renderedPages.clear();

                if (this.pageFlip) {
                    this.pageFlip.update();
                    const currentIdx = this.pageFlip.getCurrentPageIndex();
                    this.updateCentering(currentIdx);
                    const currentPage = currentIdx + 1;
                    this.renderSpread(currentPage);
                }
            }
        }, 120);
    }

    flipNext() {
        this.pageFlip?.flipNext();
    }

    flipPrev() {
        this.pageFlip?.flipPrev();
    }

    goToPage(pageNum) {
        const target = Math.max(1, Math.min(this.totalPages, pageNum));
        this.pageFlip?.turnToPage(target - 1);
    }

    zoomIn() {
        if (this.zoomScale < 1.4) {
            this.zoomScale += 0.15;
            this.applyZoom();
        }
    }

    zoomOut() {
        if (this.zoomScale > 0.75) {
            this.zoomScale -= 0.15;
            this.applyZoom();
        }
    }

    resetZoom() {
        this.zoomScale = 1.0;
        this.applyZoom();
    }

    applyZoom() {
        this.calculateDimensions();
        const pages = this.container.querySelectorAll('.flip-page');
        pages.forEach(p => {
            p.style.width = `${this.pageWidth}px`;
            p.style.height = `${this.pageHeight}px`;
        });
        this.renderedPages.clear();
        this.pageFlip?.update();
        const currentPage = (this.pageFlip?.getCurrentPageIndex() || 0) + 1;
        this.updateCentering(currentPage - 1);
        this.renderSpread(currentPage);
    }

    showLoading(show, message = 'Rendering publication…') {
        const loader = document.getElementById('reader-loading-state');
        const textEl = document.getElementById('reader-loading-text');
        if (textEl && message) {
            textEl.textContent = message;
        }
        if (loader) {
            if (show) {
                loader.style.display = 'flex';
                loader.style.opacity = '1';
            } else {
                loader.style.opacity = '0';
                loader.style.transition = 'opacity 0.25s ease';
                setTimeout(() => {
                    loader.style.display = 'none';
                }, 250);
            }
        }
    }

    showError(message) {
        this.showLoading(false);
        const errorContainer = document.getElementById('reader-error-state');
        if (errorContainer) {
            errorContainer.classList.remove('hidden');
            const msgEl = errorContainer.querySelector('.error-message');
            if (msgEl) msgEl.textContent = message;
        }
    }
}

window.PdfFlipbookReader = PdfFlipbookReader;
window.SoundEngine = sound;
window.pdfjsLib = pdfjsLib;
