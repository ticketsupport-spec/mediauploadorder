(function () {
	'use strict';

	const settings = window.omuSettings;
	const strings = settings.strings;
	const input = document.getElementById('omu-files');
	const dropZone = document.getElementById('omu-drop-zone');
	const list = document.getElementById('omu-queue');
	const uploadButton = document.getElementById('omu-upload');
	const resetButton = document.getElementById('omu-reset');
	const message = document.getElementById('omu-message');
	let queue = [];
	let started = false;
	let uploading = false;

	function button(label, fileName, disabled, action) {
		const element = document.createElement('button');
		element.type = 'button';
		element.className = 'button';
		element.textContent = label;
		element.setAttribute('aria-label', label + ': ' + fileName);
		element.disabled = disabled;
		element.addEventListener('click', action);
		return element;
	}

	function render() {
		list.replaceChildren();
		queue.forEach(function (item, index) {
			const row = document.createElement('li');
			const name = document.createElement('span');
			const status = document.createElement('span');
			const controls = document.createElement('span');
			name.className = 'omu-name';
			name.textContent = item.file.name;
			status.className = 'omu-status';
			status.textContent = strings[item.status];
			if (item.error) {
				status.textContent += ': ' + item.error;
			}
			controls.className = 'omu-controls';
			controls.append(
				button(strings.moveUp, item.file.name, started || index === 0, function () {
					[queue[index - 1], queue[index]] = [queue[index], queue[index - 1]];
					render();
				}),
				button(strings.moveDown, item.file.name, started || index === queue.length - 1, function () {
					[queue[index], queue[index + 1]] = [queue[index + 1], queue[index]];
					render();
				}),
				button(strings.remove, item.file.name, started, function () {
					queue.splice(index, 1);
					render();
				})
			);
			row.append(name, status, controls);
			list.append(row);
		});
		input.disabled = started;
		uploadButton.disabled = uploading || !queue.some(function (item) { return item.status !== 'done'; });
		uploadButton.textContent = started ? strings.retry : strings.upload;
		resetButton.disabled = uploading || queue.length === 0;
	}

	function addFiles(files) {
		if (started) {
			message.textContent = strings.dropDisabled;
			return;
		}
		Array.from(files).forEach(function (file) {
			queue.push({ file: file, status: 'pending', error: '' });
		});
		message.textContent = '';
		render();
	}

	input.addEventListener('change', function () {
		addFiles(input.files);
		input.value = '';
	});

	['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function (eventName) {
		dropZone.addEventListener(eventName, function (event) {
			event.preventDefault();
			if (eventName === 'drop') {
				addFiles(event.dataTransfer.files);
			}
		});
	});

	resetButton.addEventListener('click', function () {
		queue = [];
		started = false;
		message.textContent = '';
		render();
	});

	async function upload(item) {
		const data = new FormData();
		data.append('action', 'upload-attachment');
		data.append('_wpnonce', settings.nonce);
		data.append('async-upload', item.file, item.file.name);
		let response;
		try {
			response = await fetch(settings.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data });
		} catch (error) {
			throw new Error(strings.networkError);
		}
		let result;
		try {
			result = await response.json();
		} catch (error) {
			throw new Error(strings.unknownError);
		}
		if (!response.ok || !result || !result.success) {
			throw new Error(result && result.data && result.data.message ? result.data.message : strings.unknownError);
		}
	}

	uploadButton.addEventListener('click', async function () {
		if (uploading || queue.length === 0) {
			return;
		}
		started = true;
		uploading = true;
		message.textContent = '';
		for (let index = 0; index < queue.length; index++) {
			const item = queue[index];
			if (item.status === 'done') {
				continue;
			}
			item.status = 'uploading';
			item.error = '';
			render();
			try {
				await upload(item);
				item.status = 'done';
			} catch (error) {
				item.status = 'failed';
				item.error = error.message;
				message.textContent = strings.error;
				uploading = false;
				render();
				return;
			}
		}
		uploading = false;
		message.textContent = strings.complete;
		render();
	});
}());
