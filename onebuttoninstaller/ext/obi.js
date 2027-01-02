// Moves between the pages of the extension and sends its forms without reloading.
(function () {
	var filter = 'all', query = '', busy = false;
	// the extension shown by the carousel, and the choices about how to show them
	var current = '', choices = {view: 'carousel', text: 'under'};
	try {
		Object.keys(choices).forEach(function (key) {
			choices[key] = window.localStorage.getItem('obi-' + key) || choices[key];
		});
	} catch (error) { /* a browser which keeps nothing */ }

	function shown() {
		return Array.prototype.filter.call(document.querySelectorAll('.obi-card'), function (card) {
			return !card.hidden;
		});
	}

	// The carousel shows one card at a time, with a strip of all of them below.
	function carousel() {
		var strip = document.querySelector('.obi-strip');
		if (!strip) { return; }
		var main = document.querySelector('.obi-main');
		var on = choices.view === 'carousel';
		main.classList.toggle('obi-carousel', on);
		main.dataset.text = choices.text;
		document.querySelectorAll('.obi-seg').forEach(function (seg) {
			seg.hidden = seg.dataset.choice === 'text' && !on;
			seg.querySelectorAll('button').forEach(function (button) {
				button.setAttribute('aria-pressed', button.dataset.value === choices[seg.dataset.choice]);
			});
		});
		var cards = shown();
		var ids = cards.map(function (card) { return card.dataset.id; });
		document.querySelector('.obi-stage').classList.toggle('obi-empty', ids.length === 0);
		if (ids.length && ids.indexOf(current) < 0) { current = ids[0]; }
		document.querySelectorAll('.obi-card').forEach(function (card) {
			card.classList.toggle('current', card.dataset.id === current);
		});
		if (strip.dataset.ids !== ids.join(' ')) {
			strip.dataset.ids = ids.join(' ');
			strip.textContent = '';
			cards.forEach(function (card) {
				var button = strip.appendChild(document.createElement('button'));
				button.type = 'button';
				button.dataset.slide = card.dataset.id;
				button.appendChild(card.querySelector('.obi-logo').cloneNode(true)).draggable = false;
				button.appendChild(document.createElement('span')).textContent = card.querySelector('h3').textContent;
			});
		}
		Array.prototype.forEach.call(strip.children, function (button) {
			button.setAttribute('aria-current', button.dataset.slide === current);
			if (on && button.dataset.slide === current) {
				strip.scrollLeft += button.getBoundingClientRect().left - strip.getBoundingClientRect().left - (strip.clientWidth - button.offsetWidth) / 2;
			}
		});
	}

	function step(distance) {
		var ids = shown().map(function (card) { return card.dataset.id; });
		if (!ids.length) { return; }
		current = ids[(ids.indexOf(current) + distance + ids.length) % ids.length];
		carousel();
	}

	function choose(key, value) {
		choices[key] = value;
		try { window.localStorage.setItem('obi-' + key, value); } catch (error) { /* a browser which keeps nothing */ }
		carousel();
	}

	// What the page uses above and below the box: the rest of the window is for it.
	function stretch() {
		var box = document.querySelector('.obi');
		if (!box) { return; }
		var main = box.closest('main'), footer = document.querySelector('footer');
		var used = box.getBoundingClientRect().top + window.scrollY + (main ? main.scrollTop : 0) +
			(footer ? footer.offsetHeight : 0) + 8;
		box.style.setProperty('--obi-used', Math.ceil(used) + 'px');
		// whatever the page still adds below would make it scroll as a whole
		var page = main || document.documentElement;
		var extra = page.scrollHeight - page.clientHeight;
		if (extra > 0) { box.style.setProperty('--obi-used', Math.ceil(used + extra) + 'px'); }
	}

	function apply() {
		stretch();
		var search = document.getElementById('obi-search');
		if (!search) { return; }
		search.value = query;
		// XigmaNAS 15 puts its own button in the box; ours is for where it does not, as after a change of page.
		document.getElementById('obi-clear').hidden = query === '' || search.classList.contains('hasclearfield');
		var cards = document.querySelectorAll('.obi-card');
		var needle = query.toLowerCase();
		var matches = function (card, name) {
			return name === 'all' || card.dataset.state === name || 'cat:' + card.dataset.category === name;
		};
		cards.forEach(function (card) {
			card.hidden = !matches(card, filter) || card.textContent.toLowerCase().indexOf(needle) < 0;
		});
		document.querySelectorAll('[data-filter]').forEach(function (button) {
			button.classList.toggle('active', button.dataset.filter === filter);
			button.querySelector('span').textContent = Array.prototype.filter.call(cards, function (card) {
				return matches(card, button.dataset.filter);
			}).length;
		});
		carousel();
	}

	function progress(label) {
		var bar = document.querySelector('.obi-progress');
		if (!bar) {
			bar = document.createElement('div');
			bar.className = 'obi-progress';
			bar.setAttribute('aria-live', 'polite');
			bar.innerHTML = '<b></b><i></i>';
			document.querySelector('.obi-main').prepend(bar);
		}
		bar.querySelector('b').textContent = label;
		bar.classList.add('busy');
		return bar;
	}

	// Replaces the form, the title and the page scripts with the ones of the answer.
	function show(page, address) {
		var fresh = page.getElementById('iform');
		if (!fresh || !fresh.querySelector('.obi')) { location.assign(address); return false; }
		document.getElementById('iform').replaceWith(document.adoptNode(fresh));
		var title = document.getElementById('pgtitle'), newTitle = page.getElementById('pgtitle');
		if (title && newTitle) { title.replaceWith(document.adoptNode(newTitle)); }
		document.title = page.title;
		page.querySelectorAll('script[data-obi]').forEach(function (source) {
			var script = document.createElement('script');
			script.textContent = source.textContent;
			document.body.appendChild(script);
			script.remove();
		});
		document.querySelector('.obi-main').classList.add('obi-enter');
		apply();
		// after an update of the store: load the page again, with its new script and styles
		if (document.querySelector('#iform [data-obi-reload]')) {
			setTimeout(function () { location.reload(); }, 4000);
		}
		return true;
	}

	function load(address, label, options, push) {
		if (busy) { return; }
		busy = true;
		var bar = progress(label);
		var answered = address;
		fetch(address, Object.assign({credentials: 'same-origin'}, options))
			.then(function (response) {
				answered = response.url;
				return response.text();
			})
			.then(function (html) {
				if (!show(new DOMParser().parseFromString(html, 'text/html'), answered)) { return; }
				if (push && answered !== location.href) { history.pushState(null, '', answered); }
				window.scrollTo(0, 0);
			})
			.catch(function (error) {
				bar.querySelector('b').textContent = label + ': ' + error.message;
			})
			.finally(function () { busy = false; });
	}

	function post(data, label) {
		load(document.getElementById('iform').getAttribute('action'), label, {method: 'POST', body: data}, true);
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a.obi-item');
		if (link) {
			if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
			event.preventDefault();
			load(link.href, link.textContent, {}, true);
			return;
		}
		// a click outside the window of a description closes it
		if (event.target.matches('.obi-dialog')) {
			var box = event.target.getBoundingClientRect();
			if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) { event.target.close(); }
			return;
		}
		var button = event.target.closest('button');
		if (!button) { return; }
		if (button.dataset.value && button.parentElement.dataset.choice) {
			choose(button.parentElement.dataset.choice, button.dataset.value);
		} else if (button.dataset.step) {
			step(Number(button.dataset.step));
		} else if (button.dataset.slide) {
			// the click which ends a drag does not choose anything
			if (!dragged) { current = button.dataset.slide; carousel(); }
		} else if (button.hasAttribute('data-more')) {
			var description = button.nextElementSibling.cloneNode(true);
			description.hidden = false;
			popup('i', button.closest('.obi-card').querySelector('h3').textContent, description,
				[{label: button.dataset.closeLabel, value: ''}]);
			return;
		}
		if (button.id === 'obi-clear' || button.matches('.obi-search .clearfield')) {
			query = '';
			apply();
			document.getElementById('obi-search').focus();
		} else if (button.dataset.filter) {
			filter = button.dataset.filter;
			apply();
			document.querySelector('.obi-main').scrollTop = 0;
		} else if (button.dataset.action) {
			event.preventDefault();
			ask(button, function () {
			var data = new FormData();
			data.append('authtoken', document.querySelector('#iform [name=authtoken]').value);
			var card = button.closest('.obi-card');
			if (card) {
				data.append('id', card.dataset.id);
			}
			data.append(button.dataset.action, button.textContent);
			post(data, button.textContent + (card ? ': ' + card.querySelector('h3').textContent : ''));
			});
		}
	});
	// The only window of the store: a sign, a title, a text or some elements, and its buttons.
	// then() gets the value of the button, or '' when the window is closed in another way.
	function popup(sign, title, content, buttons, then) {
		var dialog = document.createElement('dialog');
		var add = function (parent, tag, name, text) {
			var element = parent.appendChild(document.createElement(tag));
			element.className = name;
			element.textContent = text;
			return element;
		};
		dialog.className = 'obi-dialog' + (sign === '!' ? ' obi-danger' : '');
		// the bar of the titles of the theme, with a cross which closes like the first button
		var cross = add(add(dialog, 'div', 'obi-bar', ''), 'button', 'obi-x', '×');
		cross.type = 'button';
		cross.setAttribute('aria-label', buttons[0].label);
		cross.addEventListener('click', function () { dialog.close(''); });
		var body = add(dialog, 'div', 'obi-question', '');
		add(body, 'span', 'obi-sign', sign).setAttribute('aria-hidden', 'true');
		var words = add(body, 'div', 'obi-words', '');
		add(words, 'h3', '', title);
		if (typeof content === 'string') {
			add(words, 'p', 'obi-message', content);
		} else {
			words.appendChild(content);
		}
		var row = add(dialog, 'div', 'obi-answers', '');
		var focus = buttons.map(function (entry, index) {
			// the last one is the one which goes on
			var element = add(row, 'button', 'obi-close' + (index === buttons.length - 1 ? ' obi-primary' : ''), entry.label);
			element.type = 'button';
			element.addEventListener('click', function () { dialog.close(entry.value); });
			return element;
		})[0];
		dialog.addEventListener('close', function () {
			dialog.remove();
			if (then) { then(dialog.returnValue); }
		});
		document.body.appendChild(dialog);
		dialog.showModal();
		focus.focus();
	}
	// the question of a button with data-confirm, instead of the one of the browser
	function ask(button, then) {
		if (!button || !button.dataset.confirm) { then(); return; }
		var label = button.value || button.textContent;
		var card = button.closest('.obi-card');
		popup(button.hasAttribute('data-danger') ? '!' : '?',
			label + (card ? ': ' + card.querySelector('h3').textContent : ''),
			button.dataset.confirm,
			[{label: button.dataset.cancel, value: ''}, {label: label, value: 'yes'}],
			function (answer) { if (answer === 'yes') { then(); } });
	}
	document.addEventListener('keydown', function (event) {
		if (event.target.id !== 'obi-search') { return; }
		if (event.key === 'Enter') { event.preventDefault(); }
		if (event.key === 'Escape') {
			event.target.value = query = '';
			apply();
			if (window.jQuery) { window.jQuery(event.target).trigger('change'); }
		}
	});
	// the strip moves with the wheel of the mouse, and can be dragged with it
	var drag = null, dragged = false, quiet;
	document.addEventListener('wheel', function (event) {
		var strip = event.target.closest('.obi-strip');
		if (!strip || Math.abs(event.deltaY) <= Math.abs(event.deltaX)) { return; }
		event.preventDefault();
		strip.scrollLeft += event.deltaY * (event.deltaMode === 1 ? 40 : 1);
	}, {passive: false});
	// its scroll bar shows only while it moves or the mouse is over it
	document.addEventListener('scroll', function (event) {
		var strip = event.target;
		if (!strip.classList || !strip.classList.contains('obi-strip')) { return; }
		strip.classList.add('moving');
		clearTimeout(quiet);
		quiet = setTimeout(function () { strip.classList.remove('moving'); }, 700);
	}, true);
	document.addEventListener('pointerdown', function (event) {
		var strip = event.target.closest('.obi-strip');
		dragged = false;
		if (strip && event.button === 0 && event.pointerType === 'mouse') {
			drag = {strip: strip, x: event.clientX, left: strip.scrollLeft};
		}
	});
	document.addEventListener('pointermove', function (event) {
		if (!drag || Math.abs(event.clientX - drag.x) < 6 && !dragged) { return; }
		dragged = true;
		drag.strip.scrollLeft = drag.left - (event.clientX - drag.x);
	});
	document.addEventListener('pointerup', function () { drag = null; });
	document.addEventListener('keydown', function (event) {
		var arrow = {ArrowLeft: -1, ArrowRight: 1}[event.key];
		if (!arrow || choices.view !== 'carousel' || event.altKey || event.ctrlKey || event.metaKey) { return; }
		if (event.target.closest('input,select,textarea,dialog')) { return; }
		step(arrow);
	});
	window.addEventListener('resize', stretch);
	window.addEventListener('load', stretch);
	document.addEventListener('input', function (event) {
		if (event.target.id === 'obi-search') {
			query = event.target.value;
			apply();
		}
	});
	document.addEventListener('submit', function (event) {
		if (event.target.id !== 'iform') { return; }
		event.preventDefault();
		var data = new FormData(event.target);
		var button = event.submitter;
		if (button && button.name) { data.append(button.name, button.value); }
		ask(button, function () { post(data, button ? button.value : ''); });
	});
	window.addEventListener('popstate', function () {
		load(location.href, '', {}, false);
	});
	window.addEventListener('beforeunload', function (event) {
		if (busy) { event.preventDefault(); event.returnValue = ''; }
	});
	apply();
}());
