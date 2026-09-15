/* ------------------------------------------------ */
/* A COUNTDOWN
--------------------------------------------------- */
(() => {
    "use strict";

    class QuizTimer {
        constructor(element, options = {}) {
            this.element = element;
            this.valueElement =
                element.querySelector(".quiz-timer__value");
            this.duration = Number(
                options.duration ??
                element.dataset.duration ??
                30
            );
            this.remaining = this.duration;
            this.interval = null;
            this.onTick = options.onTick ?? (() => {});
            this.onComplete = options.onComplete ?? (() => {});
            this.update();
        }
        start() {
            if (this.interval || this.remaining <= 0) {
                return;
            }
            this.startedAt = Date.now();
            this.remainingAtStart = this.remaining;
            this.lastTick = this.startedAt;
            this.interval = setInterval(() => {
                const now = Date.now();
                // Calculate from elapsed time rather than simply
                // subtracting one second. This avoids timer drift.
                const elapsed = Math.floor(
                    (now - this.startedAt) / 1000
                );
                const remaining = Math.max(
                    0,
                    this.remainingAtStart - elapsed
                );
                if (remaining !== this.remaining) {
                    this.remaining = remaining;
                    this.update();
                    this.onTick(this.remaining);
                }
                if (this.remaining <= 0) {
                    this.stop();
                    this.onComplete();
                }
            }, 100);
        }
        stop() {
            if (this.interval) {
                clearInterval(this.interval);
                this.interval = null;
            }
        }
        reset(seconds = this.duration) {
            this.stop();
            this.duration = seconds;
            this.remaining = seconds;
            this.update();
        }
        set(seconds) {
            this.stop();
            this.remaining = Math.max(0, Number(seconds));
            this.update();
            this.onTick(this.remaining);
            if (this.remaining <= 0) {
                this.onComplete();
            }
        }
        getValue() {
            return this.remaining;
        }
        update() {
            const progress =
                this.duration > 0
                    ? this.remaining / this.duration
                    : 0;
            this.element.style.setProperty(
                "--progress",
                progress
            );
            this.valueElement.textContent = this.remaining;
            this.element.setAttribute(
                "aria-label",
                `${this.remaining} Sekunden verbleibend`
            );
        }
    }
    // Make it available to the rest of the application.
    window.QuizTimer = QuizTimer;
    const element = document.querySelector("#quiz-timer");
    if (!element) {
        return;
    }
    const timer = new QuizTimer(element);
    if (element.dataset.timeremain !== undefined) {
        const timeRemain = Number(element.dataset.timeremain);
        if (Number.isInteger(timeRemain)) {
            timer.set(timeRemain);
            timer.stop();
            return;
        }
    }
    if (element.dataset.timetogo !== undefined) {
        const timetogo = Number(element.dataset.timetogo);
        if (Number.isInteger(timetogo)) {
            timer.set(timetogo);
        }
    }
    // Expose the instance for AJAX or other quiz code.
    window.quizTimer = timer;
    timer.start();
})();
/* ------------------------------------------------ */
