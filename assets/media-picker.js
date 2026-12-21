/* Native Media Library controls and progressive enhancement for document tools. */
(function () {
	'use strict';

	const el = (tag, text) => {
		const node = document.createElement(tag);
		if (text !== undefined) node.textContent = text;
		return node;
	};
	const button = (label, click) => {
		const node = el('button', label);
		node.type = 'button';
		node.className = 'button button-small';
		node.addEventListener('click', click);
		return node;
	};
	const names = new Map();
	document.addEventListener('click', function (event) {
		const picker = event.target.closest('button[data-imazeo-picker]');
		if (!picker || !window.wp || !wp.media) return;
		const input = document.getElementById(picker.dataset.imazeoPicker);
		if (!input) return;
		const types = {
			image: 'image',
			pdf: 'application/pdf',
			docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			pptx: 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
		};
		const type = types[picker.dataset.imazeoFamily];
		const frame = wp.media({ library: type ? { type } : {}, multiple: !picker.dataset.imazeoSingle });
		frame.on('select', function () {
			input.value = frame.state().get('selection').map(function (item) {
				const id = String(item.get('id'));
				names.set(id, item.get('title') || item.get('filename'));
				return id;
			}).join(',');
			input.dispatchEvent(new Event('input', { bubbles: true }));
			picker.focus();
		});
		frame.open();
	});

	const editor = document.querySelector('.iz-editor');
	if (!editor) return;
	const search = document.getElementById('iz-search');
	const groups = Array.from(document.querySelectorAll('.iz-tools details'));
	const initial = groups.map(group => group.open);
	search.addEventListener('input', () => {
		const term = search.value.trim().toLocaleLowerCase();
		groups.forEach((group, index) => {
			const links = Array.from(group.querySelectorAll('a'));
			const category = group.querySelector('summary').textContent;
			links.forEach(link => {
				link.hidden = !(category + ' ' + link.textContent).toLocaleLowerCase().includes(term);
			});
			group.hidden = links.every(link => link.hidden);
			group.open = term ? !group.hidden : initial[index];
		});
		document.querySelector('.iz-tools [role="status"]').hidden = groups.some(group => !group.hidden);
	});

	const input = name => editor.elements.namedItem(name);
	const task = input('imazeo_task').value;
	const source = input('imazeo_ids');
	const panel = editor.querySelector('.iz-inspect');
	const list = editor.querySelector('.iz-selection');
	const selection = () => source.value.split(',').filter(id => /^[1-9]\d*$/.test(id));
	if (list) {
		for (const child of list.children) names.set(child.dataset.id, child.textContent);
		const redraw = () => {
			const ids = selection();
			for (const name of ['imazeo_remote', 'imazeo_project_source']) {
				const alternative = input(name);
				if (alternative) alternative.disabled = ids.length > 0;
			}
			list.replaceChildren();
			ids.forEach((id, i) => {
				const row = el('li');
				const title = names.get(id) || '#' + id;
				row.append(el('span', title));
				const action = (label, offset) => {
					const control = button(label, () => {
						if (offset) [ids[i], ids[i + offset]] = [ids[i + offset], ids[i]];
						else ids.splice(i, 1);
						source.value = ids.join(',');
						source.dispatchEvent(new Event('input', { bubbles: true }));
						const next = list.children[i + offset] || list.lastElementChild;
						(next?.querySelector('button') || editor.querySelector('[data-imazeo-picker]')).focus();
					});
					control.setAttribute('aria-label', label + ' · ' + title);
					row.append(control);
				};
				if (i) action(list.dataset.up, -1);
				if (i < ids.length - 1) action(list.dataset.down, 1);
				action(list.dataset.remove, 0);
				list.append(row);
			});
		};
		redraw();
		source.addEventListener('input', redraw);
	}
	for (const required of editor.querySelectorAll('.iz-required')) {
		const control = required.closest('p').querySelector('input,textarea,select');
		if (control) control.required = true;
	}
	const show = (name, visible) => {
		const field = editor.querySelector('[data-option="' + name + '"]');
		if (!field) return;
		field.hidden = !visible;
		field.querySelectorAll('input,select,textarea').forEach(node => { node.disabled = !visible; });
	};
	const update = () => {
		if (task === 'pdf_watermark') {
			const image = input('query[type]').value === 'image';
			['text', 'font', 'fontSize', 'color'].forEach(key => show(key, !image));
			show('size', image);
			editor.querySelector('.iz-mark').hidden = !image;
			input('imazeo_mark').disabled = !image;
			input('imazeo_mark').required = image;
			input('body[text]').required = !image;
		} else if (task === 'pdf_resize') {
			const custom = input('query[pageSize]').value === 'custom';
			show('orientation', !custom);
			for (const key of ['widthMm', 'heightMm']) {
				show(key, custom);
				input('query[' + key + ']').required = custom;
			}
		} else if (task === 'pdf_split') {
			const ranges = input('query[splitMode]').value === 'ranges';
			show('ranges', ranges);
			input('query[ranges]').required = ranges;
		}
	};
	editor.addEventListener('change', update);
	update();
	if (!panel) return;

	const inspect = panel.querySelector('button');
	const status = panel.querySelector('[role="status"]');
	const preview = panel.querySelector('.iz-preview');
	const page = document.getElementById('iz-page');
	const labels = panel.dataset;
	let generation = 0;
	source.addEventListener('input', () => {
		generation++;
		preview.replaceChildren();
		status.textContent = '';
		for (const key of ['body[values]', 'body[boxes]', 'query[cropBox]', 'query[layout]']) {
			if (input(key)) input(key).value = '';
		}
	});

	function formFields(fields) {
		const changes = new Map();
		const grid = el('div');
		grid.className = 'iz-changes';
		const target = input('body[values]');
		try {
			for (const item of JSON.parse(target.value || '[]')) changes.set(item.name, item);
		} catch {
			status.textContent = labels.failed;
			return;
		}
		for (const field of fields.filter(item => item.editable)) {
			const label = el('label', field.label || field.name);
			const value = changes.has(field.name) ? changes.get(field.name).value : field.value;
			let control;
			if (field.type === 'checkbox') {
				control = el('input');
				control.type = 'checkbox';
				control.checked = value === true;
			} else if (field.options?.length) {
				control = el('select');
				control.multiple = !!field.multiple;
				if (!control.multiple) control.append(new Option('—', ''));
				for (const option of field.options) {
					const chosen = [value].flat().includes(option.value);
					control.append(new Option(option.label, option.value, chosen, chosen));
				}
			} else {
				control = el(field.multiline ? 'textarea' : 'input');
				control.value = value ?? '';
				if (field.maxLength > 0) control.maxLength = field.maxLength;
			}
			control.addEventListener('input', () => {
				let value = control.value;
				if (control.type === 'checkbox') value = control.checked;
				else if (control.multiple) value = Array.from(control.selectedOptions, option => option.value);
				else if (control.tagName === 'SELECT' && !value) value = null;
				if (JSON.stringify(value) === JSON.stringify(field.value)) changes.delete(field.name);
				else changes.set(field.name, { name: field.name, value });
				input('body[values]').value = changes.size ? JSON.stringify([...changes.values()]) : '';
			});
			label.append(el('br'), control);
			grid.append(label);
		}
		if (!grid.children.length) status.textContent = labels.empty;
		preview.append(grid);
	}

	function thumbnails(images, slot) {
		const layout = input('query[layout]');
		const rotation = el('select');
		rotation.setAttribute('aria-label', labels.rotation);
		for (const angle of [0, 90, 180, 270]) rotation.append(new Option(angle + '°', String(angle)));
		const grid = el('div');
		grid.className = 'iz-pages';
		images.forEach((png, i) => {
			const tile = button(labels.page + ' ' + (i + 1), () => {
				if (layout.value.split(',').length >= 100) {
					status.textContent = labels.limit;
					return;
				}
				const entry = (slot > 1 ? slot + '/' : '') + (i + 1) + ':' + rotation.value;
				layout.value = [layout.value, entry].filter(Boolean).join(',');
				status.textContent = layout.value;
			});
			if (png) {
				const img = el('img');
				img.alt = '';
				img.src = 'data:image/png;base64,' + png;
				tile.prepend(img);
			}
			grid.append(tile);
		});
		preview.append(rotation, button(labels.clear, () => { layout.value = status.textContent = ''; }), grid);
	}

	function rectangle(data) {
		const canvas = el('canvas');
		const ctx = canvas.getContext('2d');
		const image = new Image();
		const redact = task === 'pdf_redact';
		const field = input(redact ? 'body[boxes]' : 'query[cropBox]');
		let start;
		let box;
		const boxes = () => {
			try {
				const parsed = JSON.parse(field.value || '[]');
				return Array.isArray(parsed) ? parsed : [];
			} catch { return []; }
		};
		const draw = () => {
			if (!image.naturalWidth) return;
			ctx.drawImage(image, 0, 0);
			ctx.fillStyle = redact ? '#101820' : 'rgba(34,113,177,.24)';
			ctx.strokeStyle = '#2271b1';
			ctx.lineWidth = 2;
			const rows = redact ? boxes().filter(row => row?.page === data.pageNumber) : [];
			for (const r of box ? [...rows, box] : rows) {
				const coords = [r.left * canvas.width / 1000, r.top * canvas.height / 1000,
					(r.right - r.left) * canvas.width / 1000, (r.bottom - r.top) * canvas.height / 1000];
				ctx.fillRect(...coords);
				ctx.strokeRect(...coords);
			}
		};
		const point = event => {
			const rect = canvas.getBoundingClientRect();
			const edge = n => Math.max(0, Math.min(1000, Math.round(n * 1000)));
			return [edge((event.clientX - rect.left) / rect.width), edge((event.clientY - rect.top) / rect.height)];
		};
		canvas.setAttribute('aria-label', labels.drag);
		canvas.onpointerdown = event => {
			canvas.setPointerCapture(event.pointerId);
			start = point(event);
		};
		canvas.onpointermove = event => {
			if (!start) return;
			const [x, y] = point(event);
			box = { page: data.pageNumber, left: Math.min(start[0], x), top: Math.min(start[1], y),
				right: Math.max(start[0], x), bottom: Math.max(start[1], y) };
			draw();
		};
		canvas.onpointercancel = () => { start = box = null; draw(); };
		canvas.onpointerup = event => {
			if (!start) return;
			canvas.onpointermove(event);
			start = null;
			if (!box || box.left === box.right || box.top === box.bottom) return;
			if (redact) {
				const selected = boxes();
				if (selected.length < 50) field.value = JSON.stringify([...selected, box]);
				else status.textContent = labels.limit;
				box = null;
			} else field.value = [box.left, box.top, box.right, box.bottom].join(',');
			draw();
		};
		image.onload = () => {
			canvas.width = image.width;
			canvas.height = image.height;
			draw();
		};
		image.src = 'data:image/png;base64,' + data.png;
		preview.append(el('p', labels.drag), canvas, button(labels.clear, () => {
			field.value = '';
			box = null;
			draw();
		}));
	}

	inspect.addEventListener('click', async () => {
		const slot = Number(page?.value || '1');
		const id = selection()[task === 'pdf_organize' ? slot - 1 : 0];
		if (!id || (page && !page.reportValidity())) {
			status.textContent = labels.failed;
			return;
		}
		const current = ++generation;
		inspect.disabled = true;
		status.textContent = labels.loading;
		preview.replaceChildren();
		try {
			const response = await fetch(window.ajaxurl, {
				method: 'POST', credentials: 'same-origin', redirect: 'error',
				body: new URLSearchParams({ action: 'imazeo_inspect', task, attachment: id,
					page: String(slot), nonce: labels.nonce })
			});
			const { success, data } = await response.json();
			if (current !== generation) return;
			if (!success) throw new Error(typeof data === 'string' ? data : labels.failed);
			status.textContent = '';
			if (task === 'pdf_form_fields') formFields(data.fields);
			else if (task === 'pdf_organize') thumbnails(data.thumbnails, slot);
			else if (task === 'pdf_metadata') {
				const details = el('dl');
				for (const name of ['title', 'author', 'subject', 'keywords']) {
					const control = input('body[' + name + ']');
					details.append(el('dt', control.labels[0].textContent), el('dd', data[name] || '—'));
				}
				preview.append(details);
			} else {
				status.textContent = labels.page + ' ' + data.pageNumber + ' / ' + data.pageCount;
				rectangle(data);
			}
		} catch (error) {
			if (current === generation) status.textContent = error.message || labels.failed;
		} finally {
			inspect.disabled = false;
		}
	});
}());
