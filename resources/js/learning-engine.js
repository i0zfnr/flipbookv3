import { sound } from './flipbook-engine';

/**
 * Interactive Mind Test (Quiz) Engine
 */
export class MindTestEngine {
    constructor(quizContainerId, options = {}) {
        this.container = document.getElementById(quizContainerId);
        if (!this.container) return;

        this.slug = options.slug || '';
        this.submitUrl = options.submitUrl || '';
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        this.answers = {};
        this.init();
    }

    init() {
        this.container.querySelectorAll('.quiz-option-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const questionId = btn.dataset.questionId;
                const optionKey = btn.dataset.optionKey;

                // Deselect other options in this question
                this.container.querySelectorAll(`[data-question-id="${questionId}"]`).forEach(b => {
                    b.classList.remove('border-indigo-500', 'bg-indigo-500/20', 'text-indigo-200');
                    b.classList.add('border-slate-800', 'bg-slate-900/60');
                });

                // Select clicked option
                btn.classList.add('border-indigo-500', 'bg-indigo-500/20', 'text-indigo-200');
                btn.classList.remove('border-slate-800', 'bg-slate-900/60');

                this.answers[questionId] = optionKey;
                this.updateSubmitStatus();
            });
        });

        const submitBtn = this.container.querySelector('#submit-quiz-btn');
        if (submitBtn) {
            submitBtn.addEventListener('click', () => this.submit());
        }

        const resetBtn = this.container.querySelector('#reset-quiz-btn');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.reset());
        }
    }

    updateSubmitStatus() {
        const totalQuestions = this.container.querySelectorAll('.quiz-card').length;
        const answeredCount = Object.keys(this.answers).length;
        const counter = this.container.querySelector('#quiz-progress-text');
        if (counter) {
            counter.textContent = `${answeredCount} of ${totalQuestions} answered`;
        }
    }

    async submit() {
        if (!this.submitUrl) return;

        const submitBtn = this.container.querySelector('#submit-quiz-btn');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="inline-block animate-spin mr-2">⟳</span> Scoring Mind Test...`;
        }

        try {
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            };
            if (this.csrfToken) {
                headers['X-CSRF-TOKEN'] = this.csrfToken;
            }

            const res = await fetch(this.submitUrl, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({ answers: this.answers })
            });

            if (!res.ok) {
                const errData = await res.json().catch(() => ({}));
                throw new Error(errData.message || `Server error (${res.status})`);
            }

            const data = await res.json();
            this.showResults(data);
            if (data.passed) {
                if (typeof sound?.playSuccess === 'function') sound.playSuccess();
            } else {
                if (typeof sound?.playError === 'function') sound.playError();
            }
        } catch (e) {
            console.error('Quiz submission error:', e);
            alert('Failed to submit quiz: ' + (e.message || 'Please try again.'));
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        }
    }

    showResults(data) {
        const resultPanel = this.container.querySelector('#quiz-results-panel');
        if (resultPanel) {
            resultPanel.classList.remove('hidden');
            resultPanel.scrollIntoView({ behavior: 'smooth' });

            const scoreDisplay = resultPanel.querySelector('#result-score-text');
            const percentDisplay = resultPanel.querySelector('#result-percent-text');
            const feedbackDisplay = resultPanel.querySelector('#result-feedback-text');

            if (scoreDisplay) scoreDisplay.textContent = `${data.score} / ${data.total}`;
            if (percentDisplay) percentDisplay.textContent = `${data.percentage}%`;
            if (feedbackDisplay) {
                if (data.percentage >= 80) {
                    feedbackDisplay.textContent = '🌟 Outstanding Mastery! You have deeply retained this subject material.';
                } else if (data.percentage >= 60) {
                    feedbackDisplay.textContent = '👍 Great Job! You passed the Mind Test with solid conceptual understanding.';
                } else {
                    feedbackDisplay.textContent = '📖 Keep Practicing! Re-read the highlighted chapters and try again.';
                }
            }
        }

        // Highlight correct/incorrect answers and show explanations
        data.results.forEach(res => {
            const card = this.container.querySelector(`.quiz-card[data-qid="${res.question_id}"]`);
            if (!card) return;

            // Highlight chosen option
            card.querySelectorAll('.quiz-option-btn').forEach(btn => {
                const optKey = btn.dataset.optionKey;
                btn.disabled = true;
                if (optKey === res.correct_answer) {
                    btn.classList.remove('border-slate-800', 'bg-slate-900/60');
                    btn.classList.add('border-emerald-500', 'bg-emerald-500/20', 'text-emerald-300');
                } else if (optKey === res.submitted && !res.is_correct) {
                    btn.classList.remove('border-slate-800', 'bg-slate-900/60');
                    btn.classList.add('border-rose-500', 'bg-rose-500/20', 'text-rose-300');
                }
            });

            // Show explanation block
            const expEl = card.querySelector('.quiz-explanation');
            if (expEl) {
                expEl.classList.remove('hidden');
            }
        });
    }

    reset() {
        this.answers = {};
        this.container.querySelectorAll('.quiz-option-btn').forEach(b => {
            b.disabled = false;
            b.className = 'quiz-option-btn w-full text-left p-3.5 rounded-xl border border-slate-800 bg-slate-900/60 hover:border-slate-700 hover:bg-slate-800/80 transition-all text-sm font-medium text-slate-300 flex items-center justify-between group';
        });

        this.container.querySelectorAll('.quiz-explanation').forEach(el => el.classList.add('hidden'));
        const resultPanel = this.container.querySelector('#quiz-results-panel');
        if (resultPanel) resultPanel.classList.add('hidden');
        this.updateSubmitStatus();
    }
}

/**
 * Interactive Flashcards Engine
 */
export class FlashcardsEngine {
    constructor(containerId, cards = []) {
        this.container = document.getElementById(containerId);
        if (!this.container || !cards.length) return;

        this.cards = cards;
        this.currentIndex = 0;
        this.isFlipped = false;
        this.init();
    }

    init() {
        this.cardEl = this.container.querySelector('.flashcard-inner');
        this.termEl = this.container.querySelector('.flashcard-term');
        this.defEl = this.container.querySelector('.flashcard-def');
        this.catEl = this.container.querySelector('.flashcard-category');
        this.progEl = this.container.querySelector('.flashcard-progress');

        if (this.cardEl) {
            this.cardEl.addEventListener('click', () => this.flip());
        }

        const prevBtn = this.container.querySelector('#flashcard-prev-btn');
        if (prevBtn) prevBtn.addEventListener('click', () => this.prev());

        const nextBtn = this.container.querySelector('#flashcard-next-btn');
        if (nextBtn) nextBtn.addEventListener('click', () => this.next());

        const shuffleBtn = this.container.querySelector('#flashcard-shuffle-btn');
        if (shuffleBtn) shuffleBtn.addEventListener('click', () => this.shuffle());

        this.renderCard();
    }

    flip() {
        this.isFlipped = !this.isFlipped;
        if (this.cardEl) {
            if (this.isFlipped) {
                this.cardEl.classList.add('[transform:rotateY(180deg)]');
            } else {
                this.cardEl.classList.remove('[transform:rotateY(180deg)]');
            }
        }
        sound.playPageTurn();
    }

    renderCard() {
        this.isFlipped = false;
        if (this.cardEl) {
            this.cardEl.classList.remove('[transform:rotateY(180deg)]');
        }

        const item = this.cards[this.currentIndex];
        if (this.termEl) this.termEl.textContent = item.term;
        if (this.defEl) this.defEl.textContent = item.definition;
        if (this.catEl) this.catEl.textContent = item.category || 'Concept';
        if (this.progEl) this.progEl.textContent = `${this.currentIndex + 1} / ${this.cards.length}`;
    }

    next() {
        this.currentIndex = (this.currentIndex + 1) % this.cards.length;
        this.renderCard();
    }

    prev() {
        this.currentIndex = (this.currentIndex - 1 + this.cards.length) % this.cards.length;
        this.renderCard();
    }

    shuffle() {
        this.cards.sort(() => Math.random() - 0.5);
        this.currentIndex = 0;
        this.renderCard();
        sound.playSuccess();
    }
}

/**
 * Interactive Concept Matcher Mini-Game Engine
 */
export class ConceptMatchEngine {
    constructor(containerId, pairs = []) {
        this.container = document.getElementById(containerId);
        if (!this.container || !pairs.length) return;

        this.pairs = pairs;
        this.selectedTerm = null;
        this.matchedCount = 0;
        this.score = 0;
        this.init();
    }

    init() {
        const termsCol = this.container.querySelector('#match-terms-list');
        const defsCol = this.container.querySelector('#match-defs-list');
        if (!termsCol || !defsCol) return;

        termsCol.innerHTML = '';
        defsCol.innerHTML = '';

        // Shuffle terms and definitions independently
        const shuffledTerms = [...this.pairs].sort(() => Math.random() - 0.5);
        const shuffledDefs = [...this.pairs].sort(() => Math.random() - 0.5);

        shuffledTerms.forEach(item => {
            const btn = document.createElement('button');
            btn.className = 'match-term-btn w-full p-4 rounded-xl border border-slate-800 bg-slate-900 hover:border-indigo-500 hover:bg-slate-800 text-left font-semibold text-slate-200 text-sm transition-all shadow-sm';
            btn.textContent = item.term;
            btn.dataset.term = item.term;
            btn.addEventListener('click', () => this.selectTerm(btn, item.term));
            termsCol.appendChild(btn);
        });

        shuffledDefs.forEach(item => {
            const btn = document.createElement('button');
            btn.className = 'match-def-btn w-full p-4 rounded-xl border border-slate-800 bg-slate-900/80 hover:border-indigo-500 hover:bg-slate-800 text-left text-xs text-slate-300 leading-relaxed transition-all shadow-sm';
            btn.textContent = item.match;
            btn.dataset.matchFor = item.term;
            btn.addEventListener('click', () => this.selectDef(btn, item.term));
            defsCol.appendChild(btn);
        });

        const resetBtn = this.container.querySelector('#reset-match-game-btn');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.init());
        }

        this.matchedCount = 0;
        this.score = 0;
        this.updateScore();
    }

    selectTerm(btn, term) {
        if (btn.disabled) return;

        this.container.querySelectorAll('.match-term-btn').forEach(b => {
            if (!b.disabled) {
                b.classList.remove('border-indigo-500', 'bg-indigo-500/20', 'ring-2', 'ring-indigo-500');
                b.classList.add('border-slate-800', 'bg-slate-900');
            }
        });

        btn.classList.add('border-indigo-500', 'bg-indigo-500/20', 'ring-2', 'ring-indigo-500');
        btn.classList.remove('border-slate-800', 'bg-slate-900');
        this.selectedTerm = { btn, term };
    }

    selectDef(btn, forTerm) {
        if (btn.disabled || !this.selectedTerm) return;

        if (this.selectedTerm.term === forTerm) {
            // Correct match!
            sound.playSuccess();
            this.selectedTerm.btn.disabled = true;
            btn.disabled = true;

            this.selectedTerm.btn.className = 'w-full p-4 rounded-xl border border-emerald-500/50 bg-emerald-950/40 text-left font-semibold text-emerald-300 text-sm transition-all opacity-80';
            btn.className = 'w-full p-4 rounded-xl border border-emerald-500/50 bg-emerald-950/40 text-left text-xs text-emerald-300 leading-relaxed transition-all opacity-80';

            this.matchedCount++;
            this.score += 25;
            this.selectedTerm = null;
            this.updateScore();

            if (this.matchedCount === this.pairs.length) {
                const winBanner = this.container.querySelector('#match-win-banner');
                if (winBanner) winBanner.classList.remove('hidden');
            }
        } else {
            // Wrong match
            sound.playError();
            btn.classList.add('border-rose-500', 'bg-rose-950/50');
            setTimeout(() => {
                btn.classList.remove('border-rose-500', 'bg-rose-950/50');
            }, 600);
            this.score = Math.max(0, this.score - 5);
            this.updateScore();
        }
    }

    updateScore() {
        const scoreEl = this.container.querySelector('#match-score-text');
        if (scoreEl) scoreEl.textContent = `${this.score} pts`;
        const progEl = this.container.querySelector('#match-prog-text');
        if (progEl) progEl.textContent = `${this.matchedCount}/${this.pairs.length} Matched`;
    }
}

window.MindTestEngine = MindTestEngine;
window.FlashcardsEngine = FlashcardsEngine;
window.ConceptMatchEngine = ConceptMatchEngine;
