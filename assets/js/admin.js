(function () {
	'use strict';

	var state;
	var data = window.MASDAdminData || {};
	var questionsRoot = document.getElementById('masd-questions');
	var settingsRoot = document.getElementById('masd-settings');
	var jsonField = document.getElementById('masd-questionnaire-json');
	var form = document.getElementById('masd-admin-form');
	var expandedQuestions = {};
	var expandedAnswers = {};

	if (!questionsRoot || !settingsRoot || !jsonField || !form) {
		return;
	}

	state = normalizeQuestionnaire(data.questionnaire || {});

	function uid(prefix) {
		return prefix + '_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
	}

	function normalizeQuestionnaire(input) {
		input.settings = input.settings || {};
		input.settings.intro_title = input.settings.intro_title || 'ONLINE TEST';
		input.settings.intro_description = input.settings.intro_description || 'Odgovorite na nekoliko kratkih pitanja i dobijte personalizovane preporuke proizvoda za vašu kožu.';
		input.settings.intro_button_text = input.settings.intro_button_text || 'Start';
		input.questions = Array.isArray(input.questions) ? input.questions : [];
		input.questions.forEach(function (question) {
			question.id = question.id || uid('q');
			question.text = question.text || '';
			question.description = question.description || '';
			question.type = question.type === 'multiple' ? 'multiple' : 'single';
			question.enabled = question.enabled !== false;
			question.answers = Array.isArray(question.answers) ? question.answers : [];
			question.answers.forEach(function (answer) {
				answer.id = answer.id || uid('a');
				answer.text = answer.text || '';
				answer.enabled = answer.enabled !== false;
				answer.weight = Number(answer.weight || 1);
				answer.rules = answer.rules || {};
				answer.rules.product_cat = Array.isArray(answer.rules.product_cat) ? answer.rules.product_cat.map(Number) : [];
				answer.rules.attributes = answer.rules.attributes || {};
			});
		});
		return input;
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (key) {
			if (key === 'class') {
				node.className = attrs[key];
			} else if (key === 'text') {
				node.textContent = attrs[key];
			} else if (key === 'html') {
				node.innerHTML = attrs[key];
			} else {
				node.setAttribute(key, attrs[key]);
			}
		});
		(children || []).forEach(function (child) {
			node.appendChild(child);
		});
		return node;
	}

	function field(label, input) {
		return el('div', { class: 'masd-field' }, [
			el('label', { text: label }),
			input
		]);
	}

	function render() {
		renderSettings();
		renderQuestions();
		initEnhancedSelects();
		syncJson();
	}

	function renderSettings() {
		var settings = state.settings || {};
		settingsRoot.innerHTML = '';
		settingsRoot.appendChild(field('Uvodni naslov', textInput(settings.intro_title || '', function (value) {
			settings.intro_title = value;
		})));
		settingsRoot.appendChild(field('Uvodni opis', textareaInput(settings.intro_description || '', function (value) {
			settings.intro_description = value;
		})));
		settingsRoot.appendChild(field('Tekst dugmeta za početak', textInput(settings.intro_button_text || '', function (value) {
			settings.intro_button_text = value;
		})));
		settingsRoot.appendChild(field('URL stranice rezultata', textInput(settings.result_page_url || '', function (value) {
			settings.result_page_url = value;
		}, 'url')));
		settingsRoot.appendChild(field('Naslov rezultata', textInput(settings.result_title || '', function (value) {
			settings.result_title = value;
		})));
		settingsRoot.appendChild(field('Poruka kada nema rezultata', textInput(settings.empty_result_message || '', function (value) {
			settings.empty_result_message = value;
		})));
		settingsRoot.appendChild(field('Broj proizvoda', numberInput(settings.products_limit || 12, 1, 48, function (value) {
			settings.products_limit = value;
		})));
		settingsRoot.appendChild(field('Limit kandidata', numberInput(settings.candidate_pool_limit || 150, 20, 500, function (value) {
			settings.candidate_pool_limit = value;
		})));
		settingsRoot.appendChild(checkboxField('Rezervne preporuke uključene', settings.fallback_enabled !== false, function (checked) {
			settings.fallback_enabled = checked;
		}));
		settingsRoot.appendChild(checkboxField('Prikaži cenu', settings.show_price !== false, function (checked) {
			settings.show_price = checked;
		}));
		settingsRoot.appendChild(checkboxField('Prikaži dugme za dodavanje u korpu', settings.show_add_to_cart === true, function (checked) {
			settings.show_add_to_cart = checked;
		}));
		state.settings = settings;
	}

	function renderQuestions() {
		questionsRoot.innerHTML = '';

		if (!state.questions.length) {
			questionsRoot.appendChild(el('div', { class: 'masd-empty', text: 'Još nema pitanja. Dodajte prvo pitanje.' }));
			return;
		}

		state.questions.forEach(function (question, index) {
			questionsRoot.appendChild(renderQuestion(question, index));
		});
	}

	function renderQuestion(question, index) {
		var title = question.text || 'Novo pitanje';
		var isCollapsed = !expandedQuestions[question.id];
		var panel = el('div', { class: 'masd-panel' + (isCollapsed ? ' is-collapsed' : '') });
		var header = el('div', {
			class: 'masd-panel__header',
			role: 'button',
			tabindex: '0',
			'aria-expanded': isCollapsed ? 'false' : 'true'
		});
		var titleWrap = el('div', { class: 'masd-panel__title-wrap' });
		var toggle = el('button', {
			type: 'button',
			class: 'button-link masd-panel__toggle dashicons ' + (isCollapsed ? 'dashicons-arrow-down-alt2' : 'dashicons-arrow-up-alt2'),
			'aria-expanded': isCollapsed ? 'false' : 'true',
			'aria-label': isCollapsed ? 'Prikaži pitanje' : 'Sakrij pitanje',
			text: ''
		});
		function toggleQuestion() {
			expandedQuestions[question.id] = isCollapsed;
			render();
		}
		header.addEventListener('click', toggleQuestion);
		header.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				toggleQuestion();
			}
		});
		toggle.addEventListener('click', function (event) {
			event.stopPropagation();
			toggleQuestion();
		});
		titleWrap.appendChild(el('strong', { text: (index + 1) + '. ' + title }));
		titleWrap.appendChild(el('span', {
			class: 'masd-panel__summary',
			text: question.answers.length + ' odgovor' + (question.answers.length === 1 ? '' : 'a')
		}));
		header.appendChild(titleWrap);
		header.appendChild(toggle);
		panel.appendChild(header);

		var body = el('div', { class: 'masd-panel__body' });
		body.hidden = isCollapsed;
		body.appendChild(questionActions(index));
		body.appendChild(field('Tekst pitanja', textInput(question.text, function (value) {
			question.text = value;
			syncJson();
		})));
		body.appendChild(field('Opis pitanja', textareaInput(question.description || '', function (value) {
			question.description = value;
			syncJson();
		}, 'Kratak opis ili dodatno objašnjenje pitanja')));
		body.appendChild(field('Tip odgovora', selectInput(question.type, [
			{ value: 'single', label: 'Jedan odgovor' },
			{ value: 'multiple', label: 'Više odgovora' }
		], function (value) {
			question.type = value;
			syncJson();
		})));
		body.appendChild(checkboxField('Pitanje aktivno', question.enabled, function (checked) {
			question.enabled = checked;
		}));
		body.appendChild(el('h3', { text: 'Odgovori' }));

		question.answers.forEach(function (answer, answerIndex) {
			body.appendChild(renderAnswer(question, answer, index, answerIndex));
		});

		body.appendChild(el('button', { type: 'button', class: 'button masd-add-answer', text: 'Dodaj odgovor' }));
		body.lastChild.addEventListener('click', function () {
			var answer = {
				id: uid('a'),
				text: '',
				enabled: true,
				weight: 1,
				rules: { product_cat: [], attributes: {} }
			};
			question.answers.push(answer);
			expandedAnswers[answer.id] = true;
			render();
		});

		panel.appendChild(body);
		return panel;
	}

	function renderAnswer(question, answer, questionIndex, answerIndex) {
		var title = answer.text || 'Odgovor ' + (answerIndex + 1);
		var summary = answerRulesSummary(answer);
		var isCollapsed = !expandedAnswers[answer.id];
		var box = el('div', { class: 'masd-answer' + (isCollapsed ? ' is-collapsed' : '') });
		var header = el('div', {
			class: 'masd-answer__header',
			role: 'button',
			tabindex: '0',
			'aria-expanded': isCollapsed ? 'false' : 'true'
		});
		var titleWrap = el('div', { class: 'masd-answer__title-wrap' });
		var toggle = el('button', {
			type: 'button',
			class: 'button-link masd-answer__toggle dashicons ' + (isCollapsed ? 'dashicons-arrow-down-alt2' : 'dashicons-arrow-up-alt2'),
			'aria-expanded': isCollapsed ? 'false' : 'true',
			'aria-label': isCollapsed ? 'Prikaži odgovor' : 'Sakrij odgovor',
			text: ''
		});
		function toggleAnswer() {
			expandedAnswers[answer.id] = isCollapsed;
			render();
		}
		header.addEventListener('click', toggleAnswer);
		header.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				toggleAnswer();
			}
		});
		toggle.addEventListener('click', function (event) {
			event.stopPropagation();
			toggleAnswer();
		});
		titleWrap.appendChild(el('strong', { class: 'masd-answer__title', text: title }));
		titleWrap.appendChild(el('span', { class: 'masd-answer__summary', text: summary }));
		header.appendChild(titleWrap);
		header.appendChild(toggle);
		box.appendChild(header);

		var body = el('div', { class: 'masd-answer__body' });
		body.hidden = isCollapsed;
		body.appendChild(answerActions(question, questionIndex, answerIndex));
		body.appendChild(field('Tekst odgovora', textInput(answer.text, function (value) {
			answer.text = value;
			syncJson();
		})));
		body.appendChild(checkboxField('Odgovor aktivan', answer.enabled, function (checked) {
			answer.enabled = checked;
		}));
		body.appendChild(field('WooCommerce kategorije', checks(data.categories || [], answer.rules.product_cat || [], function (ids) {
			answer.rules.product_cat = ids;
		}, {
			'data-masd-rule': 'product-cat',
			'data-masd-question-id': question.id,
			'data-masd-answer-id': answer.id
		})));

		var attributesGrid = el('div', { class: 'masd-attribute-grid' });

		(data.attributes || []).forEach(function (attribute) {
			var selected = answer.rules.attributes[attribute.taxonomy] || [];
			attributesGrid.appendChild(field(attribute.label + ' (' + attribute.taxonomy + ')', attributeTermSelect(attribute.terms || [], selected, function (ids) {
				if (ids.length) {
					answer.rules.attributes[attribute.taxonomy] = ids;
				} else {
					delete answer.rules.attributes[attribute.taxonomy];
				}
			}, {
				'data-masd-rule': 'attribute',
				'data-masd-question-id': question.id,
				'data-masd-answer-id': answer.id,
				'data-masd-taxonomy': attribute.taxonomy
			})));
		});
		body.appendChild(attributesGrid);
		var priorityField = field('Prioritet odgovora', numberInput(answer.weight || 1, 0, 100, function (value) {
			answer.weight = value;
		}));
		priorityField.classList.add('masd-priority-field');
		body.appendChild(priorityField);

		box.appendChild(body);
		return box;
	}

	function answerRulesSummary(answer) {
		var rules = answer.rules || {};
		var categoryCount = Array.isArray(rules.product_cat) ? rules.product_cat.length : 0;
		var attributeCount = 0;
		var parts = [];

		Object.keys(rules.attributes || {}).forEach(function (taxonomy) {
			if (Array.isArray(rules.attributes[taxonomy])) {
				attributeCount += rules.attributes[taxonomy].length;
			}
		});

		if (categoryCount) {
			parts.push(categoryCount + ' ' + pluralize(categoryCount, 'kategorija', 'kategorije', 'kategorija'));
		}

		if (attributeCount) {
			parts.push(attributeCount + ' ' + pluralize(attributeCount, 'atribut', 'atributa', 'atributa'));
		}

		return parts.length ? parts.join(' • ') : 'Nema pravila';
	}

	function pluralize(count, one, few, many) {
		var lastTwo = count % 100;
		var last = count % 10;

		if (lastTwo >= 11 && lastTwo <= 14) {
			return many;
		}

		if (last === 1) {
			return one;
		}

		if (last >= 2 && last <= 4) {
			return few;
		}

		return many;
	}

	function questionActions(index) {
		var wrap = el('div', { class: 'masd-question-actions masd-question-actions--body' });
		wrap.addEventListener('click', function (event) {
			event.stopPropagation();
		});
		wrap.addEventListener('keydown', function (event) {
			event.stopPropagation();
		});
		wrap.appendChild(actionButton('↑ Pomeri iznad', function () {
			moveItem(state.questions, index, index - 1);
		}, index === 0));
		wrap.appendChild(actionButton('↓ Pomeri ispod', function () {
			moveItem(state.questions, index, index + 1);
		}, index === state.questions.length - 1));
		wrap.appendChild(actionButton('Obriši', function () {
			if (window.confirm('Obrisati pitanje?')) {
				state.questions.splice(index, 1);
				render();
			}
		}, false, 'danger'));
		return wrap;
	}

	function answerActions(question, questionIndex, answerIndex) {
		var wrap = el('div', { class: 'masd-answer-actions masd-answer-actions--body' });
		wrap.addEventListener('click', function (event) {
			event.stopPropagation();
		});
		wrap.addEventListener('keydown', function (event) {
			event.stopPropagation();
		});
		wrap.appendChild(actionButton('↑ Pomeri iznad', function () {
			moveItem(question.answers, answerIndex, answerIndex - 1);
		}, answerIndex === 0));
		wrap.appendChild(actionButton('↓ Pomeri ispod', function () {
			moveItem(question.answers, answerIndex, answerIndex + 1);
		}, answerIndex === question.answers.length - 1));
		wrap.appendChild(actionButton('Obriši', function () {
			if (window.confirm('Obrisati odgovor?')) {
				question.answers.splice(answerIndex, 1);
				render();
			}
		}, false, 'danger'));
		return wrap;
	}

	function actionButton(text, onClick, disabled, variant) {
		var className = 'button';
		if (variant) {
			className += ' masd-button--' + variant;
		}
		var button = el('button', { type: 'button', class: className, text: text });
		button.disabled = !!disabled;
		button.addEventListener('click', onClick);
		return button;
	}

	function moveItem(list, from, to) {
		if (to < 0 || to >= list.length) {
			return;
		}
		list.splice(to, 0, list.splice(from, 1)[0]);
		render();
	}

	function textInput(value, onChange, type) {
		var input = el('input', { type: type || 'text', value: value || '' });
		input.addEventListener('input', function () {
			onChange(input.value);
			syncJson();
		});
		return input;
	}

	function textareaInput(value, onChange, placeholder) {
		var input = el('textarea', { rows: '4' });
		input.value = value || '';
		if (placeholder) {
			input.setAttribute('placeholder', placeholder);
		}
		input.addEventListener('input', function () {
			onChange(input.value);
			syncJson();
		});
		return input;
	}

	function numberInput(value, min, max, onChange) {
		var input = el('input', { type: 'number', min: min, max: max, value: value });
		input.addEventListener('input', function () {
			onChange(Number(input.value || 0));
			syncJson();
		});
		return input;
	}

	function selectInput(value, options, onChange) {
		var select = el('select');
		options.forEach(function (option) {
			var node = el('option', { value: option.value, text: option.label });
			node.selected = option.value === value;
			select.appendChild(node);
		});
		select.addEventListener('change', function () {
			onChange(select.value);
			syncJson();
		});
		return select;
	}

	function attributeTermSelect(items, selected, onChange, attrs) {
		var selectedMap = {};
		var selectedIds = normalizeIds(selected);
		var selectAttrs = Object.assign({
			class: 'masd-attribute-select',
			multiple: 'multiple',
			'data-placeholder': 'Izaberite vrednosti atributa',
			'data-masd-selected': JSON.stringify(selectedIds)
		}, attrs || {});
		var select = el('select', selectAttrs);

		selectedIds.forEach(function (id) {
			selectedMap[id] = true;
		});

		items.forEach(function (item) {
			var option = el('option', { value: item.id, text: item.name });
			option.selected = !!selectedMap[Number(item.id)];
			option.defaultSelected = option.selected;
			select.appendChild(option);
		});

		select.addEventListener('change', function () {
			var ids = getSelectedIds(select);
			onChange(ids);
			syncJson();
		});

		return select;
	}

	function initEnhancedSelects() {
		var $ = window.jQuery;

		if (!$ || !$.fn || !$.fn.selectWoo) {
			return;
		}

		$('.masd-attribute-select').each(function () {
			var select = $(this);
			var selectedIds;

			if (this.closest('[hidden]') || select.hasClass('masd-selectwoo-ready')) {
				return;
			}

			selectedIds = getInitialSelectedIds(this);

			select.selectWoo({
				allowClear: true,
				placeholder: select.data('placeholder') || 'Izaberite vrednosti atributa',
				width: '100%'
			});
			if (selectedIds.length) {
				select.val(selectedIds.map(String)).trigger('change.select2');
			}
			select.on('select2:select.masd select2:unselect.masd change.masd', function () {
				syncRulesFromDom();
				syncJson();
			});
			select.addClass('masd-selectwoo-ready');
		});
	}

	function checkboxField(label, checked, onChange) {
		var input = el('input', { type: 'checkbox' });
		input.checked = !!checked;
		input.addEventListener('change', function () {
			onChange(input.checked);
			syncJson();
		});
		var labelNode = el('label');
		labelNode.appendChild(input);
		labelNode.appendChild(document.createTextNode(' ' + label));
		return el('div', { class: 'masd-field' }, [labelNode]);
	}

	function checks(items, selected, onChange, attrs) {
		var selectedMap = {};
		(selected || []).map(Number).forEach(function (id) {
			selectedMap[id] = true;
		});

		var wrapAttrs = Object.assign({ class: 'masd-check-grid' }, attrs || {});
		var wrap = el('div', wrapAttrs);
		items.forEach(function (item) {
			var input = el('input', { type: 'checkbox', value: item.id });
			input.checked = !!selectedMap[Number(item.id)];
			input.addEventListener('change', function () {
				var ids = [];
				Array.prototype.forEach.call(wrap.querySelectorAll('input:checked'), function (checkedInput) {
					ids.push(Number(checkedInput.value));
				});
				onChange(ids);
				syncJson();
			});
			var label = el('label');
			label.appendChild(input);
			label.appendChild(document.createTextNode(' ' + item.name));
			wrap.appendChild(label);
		});
		return wrap;
	}

	function syncJson() {
		syncRulesFromDom();
		jsonField.value = JSON.stringify(state);
	}

	function syncRulesFromDom() {
		(state.questions || []).forEach(function (question) {
			(question.answers || []).forEach(function (answer) {
				answer.rules = answer.rules || {};
				answer.rules.product_cat = getCheckedRuleIds('product-cat', question.id, answer.id);
				answer.rules.attributes = answer.rules.attributes || {};

				Array.prototype.forEach.call(document.querySelectorAll('[data-masd-rule="attribute"]'), function (select) {
					if (select.getAttribute('data-masd-question-id') !== question.id || select.getAttribute('data-masd-answer-id') !== answer.id) {
						return;
					}

					var taxonomy = select.getAttribute('data-masd-taxonomy');
					var ids = getSelectedIds(select);

					if (taxonomy && ids.length) {
						answer.rules.attributes[taxonomy] = ids;
					} else if (taxonomy) {
						delete answer.rules.attributes[taxonomy];
					}
				});
			});
		});
	}

	function getCheckedRuleIds(rule, questionId, answerId) {
		var ids = [];

		Array.prototype.forEach.call(document.querySelectorAll('[data-masd-rule="' + rule + '"]'), function (wrap) {
			if (wrap.getAttribute('data-masd-question-id') !== questionId || wrap.getAttribute('data-masd-answer-id') !== answerId) {
				return;
			}

			Array.prototype.forEach.call(wrap.querySelectorAll('input:checked'), function (input) {
				ids.push(Number(input.value));
			});
		});

		return ids.filter(function (id) {
			return id > 0;
		});
	}

	function getSelectedIds(select) {
		var $ = window.jQuery;
		var jqueryValue;

		if ($ && $.fn && $.fn.selectWoo) {
			jqueryValue = $(select).val();
			if (typeof jqueryValue !== 'undefined' && jqueryValue !== null) {
				return normalizeIds(jqueryValue);
			}
		}

		return getNativeSelectedIds(select);
	}

	function getNativeSelectedIds(select) {
		var ids = [];
		Array.prototype.forEach.call(select.selectedOptions || [], function (option) {
			ids.push(Number(option.value));
		});

		return normalizeIds(ids);
	}

	function getInitialSelectedIds(select) {
		var stored = select.getAttribute('data-masd-selected') || '[]';

		try {
			return normalizeIds(JSON.parse(stored));
		} catch (error) {
			return getNativeSelectedIds(select);
		}
	}

	function normalizeIds(value) {
		var values = Array.isArray(value) ? value : [value];

		return values.map(function (id) {
			return Number(id);
		}).filter(function (id) {
			return id > 0;
		});
	}

	document.querySelector('[data-masd-add-question]').addEventListener('click', function () {
		var question = {
			id: uid('q'),
			text: '',
			type: 'single',
			enabled: true,
			answers: []
		};
		state.questions.push(question);
		expandedQuestions[question.id] = true;
		render();
	});

	form.addEventListener('submit', syncJson);

	render();
})();
