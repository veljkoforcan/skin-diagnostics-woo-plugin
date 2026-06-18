(function () {
	'use strict';

	var root = document.querySelector('[data-masd-questionnaire]');
	var config = window.MASD || {};

	if (!root) {
		return;
	}

	var intro = root.querySelector('[data-masd-intro]');
	var flow = root.querySelector('[data-masd-flow]');
	var steps = Array.prototype.slice.call(root.querySelectorAll('[data-masd-step]'));
	var current = 0;
	var isIntro = true;
	var startBtn = root.querySelector('[data-masd-start]');
	var backBtn = root.querySelector('[data-masd-back]');
	var nextBtn = root.querySelector('[data-masd-next]');
	var submitBtn = root.querySelector('[data-masd-submit]');
	var message = root.querySelector('[data-masd-message]');
	var progress = root.querySelector('[data-masd-progress]');
	var progressCurrent = root.querySelector('[data-masd-progress-current]');
	var progressBar = root.querySelector('[data-masd-progress-bar]');

	if (!steps.length) {
		return;
	}

	function setMessage(text) {
		if (message) {
			message.textContent = text || '';
		}
	}

	function selectedAnswersForStep(step) {
		return Array.prototype.slice.call(step.querySelectorAll('[data-masd-answer].is-selected'));
	}

	function activeStep() {
		return steps[current];
	}

	function currentStepHasAnswer() {
		return !isIntro && selectedAnswersForStep(activeStep()).length > 0;
	}

	function updateControls() {
		var isLast = current === steps.length - 1;
		var hasAnswer = currentStepHasAnswer();

		if (progress) {
			progress.hidden = isIntro;
		}

		if (backBtn) {
			backBtn.hidden = isIntro || current === 0;
		}

		if (nextBtn) {
			nextBtn.hidden = isIntro || isLast;
			nextBtn.disabled = !hasAnswer;
		}

		if (submitBtn) {
			submitBtn.hidden = isIntro || !isLast;
			submitBtn.disabled = !hasAnswer;
		}
	}

	function renderStep() {
		if (intro) {
			intro.classList.toggle('is-active', isIntro);
		}

		if (flow) {
			flow.hidden = isIntro;
		}

		steps.forEach(function (step, index) {
			step.classList.toggle('is-active', !isIntro && index === current);
		});

		if (progressCurrent) {
			progressCurrent.textContent = String(current + 1);
		}

		if (progressBar) {
			progressBar.style.width = String(((current + 1) / steps.length) * 100) + '%';
		}

		updateControls();
		setMessage('');
	}

	function showChoiceMessage() {
		setMessage(config.i18n && config.i18n.chooseAnswer ? config.i18n.chooseAnswer : 'Izaberite odgovor prije nastavka.');
	}

	root.addEventListener('click', function (event) {
		var answer = event.target.closest('[data-masd-answer]');

		if (!answer || !root.contains(answer)) {
			return;
		}

		var step = answer.closest('[data-masd-step]');
		var type = step.getAttribute('data-question-type') || 'single';

		if (type !== 'multiple') {
			Array.prototype.forEach.call(step.querySelectorAll('[data-masd-answer]'), function (button) {
				button.classList.remove('is-selected');
				button.setAttribute('aria-pressed', 'false');
			});
			answer.classList.add('is-selected');
		} else {
			answer.classList.toggle('is-selected');
		}

		answer.setAttribute('aria-pressed', answer.classList.contains('is-selected') ? 'true' : 'false');
		setMessage('');
		updateControls();
	});

	if (startBtn) {
		startBtn.addEventListener('click', function () {
			isIntro = false;
			current = 0;
			renderStep();
		});
	}

	if (backBtn) {
		backBtn.addEventListener('click', function () {
			if (current > 0) {
				current--;
				renderStep();
			}
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			if (!currentStepHasAnswer()) {
				showChoiceMessage();
				updateControls();
				return;
			}

			if (current < steps.length - 1) {
				current++;
				renderStep();
			}
		});
	}

	if (submitBtn) {
		submitBtn.addEventListener('click', function () {
			var answers = [];

			if (!currentStepHasAnswer()) {
				showChoiceMessage();
				updateControls();
				return;
			}

			steps.forEach(function (step) {
				selectedAnswersForStep(step).forEach(function (answer) {
					answers.push(answer.getAttribute('data-answer-id'));
				});
			});

			submitBtn.disabled = true;
			setMessage('');

			var body = new window.URLSearchParams();
			body.append('action', 'masd_submit_answers');
			body.append('nonce', config.nonce || '');
			answers.forEach(function (answerId) {
				body.append('answers[]', answerId);
			});

			window.fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: body.toString()
			}).then(function (response) {
				return response.json();
			}).then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.resultUrl) {
					window.location.href = payload.data.resultUrl;
					return;
				}
				throw new Error('Invalid response');
			}).catch(function () {
				submitBtn.disabled = false;
				updateControls();
				setMessage(config.i18n && config.i18n.error ? config.i18n.error : 'Doslo je do greske. Pokusajte ponovo.');
			});
		});
	}

	renderStep();
})();
