// Filters the cards and installs without reloading the page.
(function () {
	var filter = 'all', query = '', busy = false;

	function apply() {
		var cards = document.querySelectorAll('.obi-card');
		var count = {all: cards.length, installed: 0, missing: 0};
		cards.forEach(function (card) {
			var state = card.dataset.state;
			if (state === 'installed' || state === 'missing') { count[state]++; }
			card.hidden = (filter !== 'all' && state !== filter) || card.textContent.toLowerCase().indexOf(query) < 0;
		});
		document.querySelectorAll('[data-filter]').forEach(function (button) {
			button.classList.toggle('active', button.dataset.filter === filter);
			button.querySelector('span').textContent = count[button.dataset.filter];
		});
	}

	function send(data, label) {
		if (busy) { return; }
		busy = true;
		var progress = document.querySelector('.obi-progress');
		progress.querySelector('b').textContent = label;
		progress.classList.add('busy');
		progress.scrollIntoView({block: 'nearest'});
		data.append('authtoken', document.querySelector('#iform [name=authtoken]').value);
		var form = document.getElementById('iform');
		fetch(form.getAttribute('action'), {method: 'POST', body: data, credentials: 'same-origin'})
			.then(function (response) { return response.text(); })
			.then(function (html) {
				var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('iform');
				if (!fresh) { location.reload(); return; }
				document.getElementById('iform').replaceWith(document.adoptNode(fresh));
				document.getElementById('obi-search').value = query;
				apply();
				document.querySelector('.obi-main').scrollIntoView({block: 'start'});
			})
			.catch(function (error) {
				progress.querySelector('b').textContent = label + ': ' + error.message;
			})
			.finally(function () { busy = false; });
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('button');
		if (!button) { return; }
		if (button.dataset.filter) {
			filter = button.dataset.filter;
			apply();
		} else if (button.dataset.action) {
			event.preventDefault();
			if (button.dataset.confirm && !confirm(button.dataset.confirm)) { return; }
			var data = new FormData();
			var card = button.closest('.obi-card');
			if (card) {
				card.querySelectorAll('input[type=hidden]').forEach(function (input) { data.append(input.name, input.value); });
			}
			data.append(button.dataset.action, button.textContent);
			send(data, button.textContent + (card ? ': ' + card.querySelector('h3').textContent : ''));
		}
	});
	document.addEventListener('input', function (event) {
		if (event.target.id === 'obi-search') {
			query = event.target.value.toLowerCase();
			apply();
		}
	});
	document.addEventListener('submit', function (event) { event.preventDefault(); });
	window.addEventListener('beforeunload', function (event) {
		if (busy) { event.preventDefault(); event.returnValue = ''; }
	});
	apply();
}());
