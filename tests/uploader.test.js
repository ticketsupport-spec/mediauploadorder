const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
	constructor() {
		this.children = [];
		this.listeners = {};
		this.disabled = false;
		this.textContent = '';
		this.files = [];
	}
	addEventListener(name, callback) { this.listeners[name] = callback; }
	setAttribute() {}
	append(...children) { this.children.push(...children); }
	replaceChildren(...children) { this.children = children; }
	dispatch(name, event = {}) { return this.listeners[name](event); }
}

function setup(fetch) {
	const ids = ['omu-files', 'omu-drop-zone', 'omu-queue', 'omu-upload', 'omu-reset', 'omu-message'];
	const elements = Object.fromEntries(ids.map((id) => [id, new Element()]));
	const strings = Object.fromEntries([
		'pending', 'uploading', 'done', 'failed', 'moveUp', 'moveDown', 'remove',
		'upload', 'retry', 'complete', 'error', 'unknownError', 'networkError', 'dropDisabled'
	].map((name) => [name, name]));
	class FormDataMock {
		constructor() { this.values = {}; }
		append(name, value) { this.values[name] = value; }
	}
	vm.runInNewContext(fs.readFileSync('assets/admin.js', 'utf8'), {
		window: { omuSettings: { ajaxUrl: '/ajax', nonce: 'nonce', strings } },
		document: {
			getElementById: (id) => elements[id],
			createElement: () => new Element()
		},
		FormData: FormDataMock,
		fetch
	});
	return elements;
}

const success = { ok: true, json: async () => ({ success: true }) };

test('uploads the adjusted queue in order and waits for each request', async () => {
	const calls = [];
	let finishFirst;
	const elements = setup((url, options) => {
		calls.push(options.body.values);
		return calls.length === 1 ? new Promise((resolve) => { finishFirst = resolve; }) : Promise.resolve(success);
	});
	elements['omu-files'].files = [{ name: 'one.jpg' }, { name: 'two.jpg' }, { name: 'three.jpg' }];
	elements['omu-files'].dispatch('change');
	// Move the last file up once: one, three, two.
	elements['omu-queue'].children[2].children[2].children[0].dispatch('click');
	const uploading = elements['omu-upload'].dispatch('click');
	assert.deepEqual(calls.map((call) => call['async-upload'].name), ['one.jpg']);
	assert.equal(elements['omu-files'].disabled, true);
	assert.equal(elements['omu-reset'].disabled, true);
	finishFirst(success);
	await uploading;
	assert.deepEqual(calls.map((call) => call['async-upload'].name), ['one.jpg', 'three.jpg', 'two.jpg']);
	assert.ok(calls.every((call) => call.action === 'upload-attachment' && call._wpnonce === 'nonce'));
	assert.equal(elements['omu-message'].textContent, 'complete');
	assert.equal(elements['omu-upload'].disabled, true);
});

test('stops on failure and retries without re-uploading completed files', async () => {
	const calls = [];
	const elements = setup(async (url, options) => {
		const name = options.body.values['async-upload'].name;
		calls.push(name);
		if (calls.length === 2) {
			return { ok: true, json: async () => ({ success: false, data: { message: 'Rejected' } }) };
		}
		return success;
	});
	elements['omu-files'].files = [{ name: 'a' }, { name: 'b' }, { name: 'c' }];
	elements['omu-files'].dispatch('change');
	await elements['omu-upload'].dispatch('click');
	assert.deepEqual(calls, ['a', 'b']);
	assert.equal(elements['omu-message'].textContent, 'error');
	assert.equal(elements['omu-queue'].children[1].children[1].textContent, 'failed: Rejected');
	await elements['omu-upload'].dispatch('click');
	assert.deepEqual(calls, ['a', 'b', 'b', 'c']);
	assert.equal(elements['omu-message'].textContent, 'complete');
});
