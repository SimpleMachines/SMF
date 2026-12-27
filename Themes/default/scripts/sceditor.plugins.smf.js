/**
 * Simple Machines Forum (SMF)
 *
 * @package SMF
 * @author Simple Machines https://www.simplemachines.org
 * @copyright 2026 Simple Machines and individual contributors
 * @license https://www.simplemachines.org/about/smf/license.php BSD
 *
 * @version 3.0 Alpha 5-dev
 */

(sceditor => {

	// Fall back to the physical key when the native access key cannot be typed
	// with a non-Latin layout. Keep native access keys for Latin layouts.
	function handleEditorAccessKey(event, form = event.currentTarget) {
		if (event.defaultPrevented || event.isComposing || !event.altKey || event.metaKey ||
			typeof event.key !== 'string' || event.key.length !== 1 || /^[a-z]$/i.test(event.key)) {
			return;
		}

		const isMac = /Macintosh/i.test(navigator.userAgent);
		const isFirefox = /Firefox/i.test(navigator.userAgent);

		// Match the modifiers advertised by SMF, without capturing AltGr.
		if (event.ctrlKey !== isMac || event.shiftKey !== (!isMac && isFirefox) ||
			(!isMac && event.getModifierState('AltGraph'))) {
			return;
		}

		const key = {KeyS: 's', KeyP: 'p', KeyD: 'd'}[event.code];
		if (!key) {
			return;
		}

		const button = form.querySelector('.post_button_container input[type="submit"][accesskey="' + key + '"]:not(:disabled)');

		if (!button || !button.getClientRects().length) {
			return;
		}

		event.preventDefault();

		// Use the existing button handlers, including draft confirmation and validation.
		if (!event.repeat) {
			button.click();
		}
	}

	function bindEditorAccessKeys(textarea, instance) {
		const form = textarea.form;

		if (!form || !instance) {
			return;
		}

		// Source mode and other form fields share the main document.
		form.addEventListener('keydown', handleEditorAccessKey, true);

		// WYSIWYG mode uses a separate document, so its events do not bubble to the form.
		const iframeDocument = instance.getContentAreaContainer().contentDocument;
		if (iframeDocument) {
			iframeDocument.addEventListener('keydown', event => handleEditorAccessKey(event, form), true);
		}
	}

	sceditor.plugins.smf = function ()
	{
		let editor;
		let opts;
		let line;

		const appendEmoticon = (code, { newRow, url, tooltip }) => {
			if (newRow) {
				line.appendChild(document.createElement('br'));
			}

			const i = document.createElement("img");
			i.src = opts.emoticonsRoot + url;
			i.alt = code;
			i.title = tooltip;
			line.appendChild(i);
		};

		const createPopup = el => {
			const t = document.createElement("div");
			const cover = document.createElement('div');
			const root = document.createElement('div');

			const hide = () => {
				cover.classList.remove('show');
				document.removeEventListener('keydown', esc);

				let removed = false;

				const cleanup = () => {
					if (!removed) {
						removed = true;
						cover.removeEventListener('transitionend', onTransitionEnd);
						cover.remove();
					}
				};

				const onTransitionEnd = e => {
					if (e.propertyName === 'opacity') {
						cleanup();
					}
				};

				// Wait until CSS transition finishes, then remove from DOM.
				cover.addEventListener('transitionend', onTransitionEnd);

				// Fallback: remove if no CSS transition.
				setTimeout(cleanup, 5000);
			};

			const esc = ({keyCode}) => {
				if (keyCode === 27)
					hide();
			};

			const a = document.createElement('button');

			root.appendChild(a);
			cover.appendChild(root);
			document.body.appendChild(cover);
			root.id = 'popup-container';
			cover.id = 'popup';
			a.id = 'close';
			cover.addEventListener('click', ({ target }) => {
				if (target.id === 'popup')
					hide();
			});
			a.addEventListener('click', hide);
			document.addEventListener('keydown', esc);
			root.appendChild(el);
			root.appendChild(a);
			cover.classList.add('show');
			editor.hidePopup = hide;

			return root;
		};

		const ev = ({ children, nextSibling }, col, row) => {
			for (let i = 1; i <= 144; i++) {
				children[i - 1].className = Math.ceil(i / 12) <= col && (i % 12 || 12) <= row ? 'active' : '';
			}
			nextSibling.textContent = col + 'x' + row;
		};

		const tbl = callback => {
			const content = document.createElement('div');
			content.className = 'sceditor-insert-table';
			const div = document.createElement('div');
			div.className = 'sceditor-insert-table-grid';
			div.addEventListener('mouseleave', ev.bind(null, div, 0, 0));
			const div2 = document.createElement('div');
			div2.className = 'largetext';
			div2.textContent = '0x0';

			for (let i = 1; i <= 144; i++) {
				const row = i % 12 || 12;
				const col = Math.ceil(i / 12);
				const span = document.createElement('span');
				span.className = 'windowbg';
				span.dataset.col = col;
				span.dataset.row = row;
				div.appendChild(span);
			}

			div.addEventListener('mouseenter', function (e) {
				if (e.target.tagName === 'SPAN') {
					const col = Number(e.target.dataset.col);
					const row = Number(e.target.dataset.row);
					ev.call(null, div, col, row);
				}
			}, true);
			div.addEventListener('click', function (e) {
				if (e.target.tagName === 'SPAN') {
					const col = Number(e.target.dataset.col);
					const row = Number(e.target.dataset.row);
					callback(col, row);
					editor.hidePopup();
					editor.focus();
				}
			});
			content.append(div, div2);
			createPopup(content);
		};

		this.init = function ()
		{
			editor = this;
			opts = editor.opts;

			if (opts.emoticonsEnabled)
			{
				const emoticons = opts.emoticons;
				const content = opts.smileyContainer;
				if (emoticons.dropdown && content)
				{
					line = document.createDocumentFragment();
					sceditor.utils.each(emoticons.dropdown, appendEmoticon);
					content.appendChild(line);
				}

				const smileyClick = function(e) {
					const target = e.target;
					if (target.tagName === 'IMG' && target.alt) {
						if (editor.inSourceMode())
							editor.insertText(' ' + target.alt + ' ');
						else
							editor.wysiwygEditorInsertHtml(' <img src="' + target.src + '" data-sceditor-emoticon="' + target.alt + '"> ');
						e.preventDefault();
					}
				};

				if (emoticons.more)
				{
					const moreButton = document.createElement('button');
					moreButton.type = 'button';
					moreButton.className = 'button';
					moreButton.textContent = editor._('More');
					moreButton.addEventListener('click', e => {
						line = document.createDocumentFragment();
						sceditor.utils.each(emoticons.more, appendEmoticon);
						const popupContent = createPopup(line);
						popupContent.addEventListener('click', smileyClick);

						e.preventDefault();
					});
					content.appendChild(moreButton);
				}
				content.className = 'sceditor-insertemoticon';
				content.addEventListener('click', smileyClick);
			}

			editor.commands.table = {
				state(parents, firstBlock) {
					return firstBlock && firstBlock.closest('table') ? 1 : 0;
				},
				exec() {
					tbl((cols, rows) => {
						editor.wysiwygEditorInsertHtml(
							'<table><tr><td>',
							'</td>' + '<td><br></td>'.repeat(cols - 1) +
								('</tr><tr>' + '<td><br></td>'.repeat(cols)).repeat(rows - 1) +
							'</tr></table>'
						);
					});
				},
				txtExec() {
					tbl((cols, rows) => {
						editor.insertText(
							'[table]\n[tr]\n[td]',
							'[/td]' + '\n[td][/td]'.repeat(cols - 1) +
								('\n[/tr]\n[tr]' + '\n[td][/td]'.repeat(cols)).repeat(rows - 1) +
							'\n[/tr]\n[/table]'
						);
					});
				},
			};

			// Dropdown can get misplaced because of mismatched offsets
			// https://stackoverflow.com/q/77738288/4710434
			const fn = editor.createDropDown;
			this.createDropDown = function (menuItem, name, content) {
				fn(menuItem, name, content);
				const dropdown = document.querySelector('.sceditor-dropdown');
				if (dropdown) {
					document.body.appendChild(dropdown);
				}
			};

			// Submit shortcut
			// https://stackoverflow.com/a/77738059
			this.addShortcut('ctrl+enter', function () {
				editor.opts.original.form.submit();
			});

			editor.insertQuoteFast = messageid => {
				getXMLDocument(
					smf_prepareScriptUrl(smf_scripturl) + 'action=quotefast;quote=' + messageid + ';xml',
					XMLDoc => {
						let text = '';
						const quoteNode = XMLDoc.getElementsByTagName('quote')[0];
						const nodes = quoteNode.childNodes;
						for (let i = 0, n = nodes.length; i < n; i++)
							text += nodes[i].nodeValue;
						editor.insert(text);

						// Manually move cursor to after the quote.
						const rangeHelper = editor.getRangeHelper();
						const parent = rangeHelper.parentNode();
						if (parent && parent.nodeName === 'BLOCKQUOTE') {
							const range = rangeHelper.selectedRange();
							range.setStartAfter(parent);
							rangeHelper.selectRange(range);
						}

						ajax_indicator(false);
					}
				);
			};

			editor.addStyleshet = path => {
				const iframe = editor.getContentAreaContainer();
				const el = iframe.contentDocument.createElement('link');
				el.type = 'text/css';
				el.href = path;

				iframe.contentDocument.head.appendChild(el);
			};
		};

		this.signalReady = function () {
			const toolbarGroups = this.opts.toolbarContainer.children[0].children;
			for (const group of toolbarGroups) {
				for (const button of group.children) {
					const cmd = button.dataset.sceditorCommand;

					// Create a pseudo linebreak.
					if (this.opts.toolbar.includes(cmd + '||')) {
						button.parentNode.after(document.createElement('div'));
					}

					// Add icon to custom buttons.
					if (this.opts.customTextualCommands[cmd]) {
						button.firstChild.style.backgroundImage = 'url(' + smf_default_theme_url + '/images/bbc/' + this.opts.customTextualCommands[cmd].image + '.png)';
					}

					// Add arrowhead to buttons.
					if (this.opts.commandsWithDropdown[cmd]) {
						button.classList.add('with-dropdown');
					}

					// This button uses text without an icon.
					if (this.opts.textOnlyCommands[cmd]) {
						button.classList.add('text');
					}

					// Show text alongside the icon on this button.
					if (this.opts.commandsWithText[cmd]) {
						button.classList.add('text-icon');
					}
				}
			}

			/*
			 * Copy variables from variants into the iframe.
			 *
			 * What you type into is a document of its own, so nothing the page
			 * declares reaches it. The tokens are copied in here, and the dark
			 * ones have to come with them or the editing surface stays white on
			 * a dark forum.
			 */
			const iframe = editor.getContentAreaContainer();
			const el = iframe.contentDocument.createElement('style');
			el.type = 'text/css';
			let css = '';

			// The colour mode blocks are ':root[data-mode="dark"]' and friends,
			// so matching ':root' alone walks straight past them.
			const wantedRoot = selector => selector === ':root' || selector?.startsWith(':root[data-mode');

			for (const sheet of document.styleSheets) {
				if (sheet.href?.includes('/index_') || sheet.href?.includes('/variables')) {
					for (const rule of sheet.cssRules) {
						css += rule.cssText;
					}
				} else if (sheet.href?.includes('/minified_') || sheet.href?.includes('/dark')) {
					for (const rule of sheet.cssRules) {
						if (wantedRoot(rule.selectorText)) {
							css += rule.cssText;
						}
					}
				}
			}
			el.innerHTML = css;

			/*
			 * Tell the iframe which mode it is in.
			 *
			 * 'system' is resolved to the mode it currently means rather than
			 * passed through: outside, the browser is asked by a media
			 * attribute on the stylesheet, and there is no such attribute on
			 * anything in here. Left as 'system' the rules would match whatever
			 * the reader's own setting is, so the editor would go dark on a
			 * forum deliberately kept light.
			 */
			const setMode = () => {
				const mode = document.documentElement.dataset.mode;

				if (!mode) {
					return;
				}

				iframe.contentDocument.documentElement.dataset.mode = mode !== 'system' ? mode :
					(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
			};

			setMode();

			// A reader on 'system' can change their mind while the editor is open.
			if (document.documentElement.dataset.mode === 'system') {
				window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', setMode);
			}
			iframe.contentDocument.head.appendChild(el);

			// Override these functions in order to convince SCEditor not to
			// delete tabs.  Supporting Markdown means we need to keep them.
			const getSourceVal = editor.getSourceEditorValue;
			const setSourceVal = editor.setSourceEditorValue;
			const wysiwygEditor = editor.getContentAreaContainer();
			const sourceEditor = wysiwygEditor.nextSibling;
			const editorContainer = wysiwygEditor.parentNode;

			editor.getSourceEditorValue = function (filter) {
				if (filter !== false && sourceEditor.value.includes('\t')) {
					sourceEditor.value = sourceEditor.value.replaceAll('\t', '[tab]');
				}

				return getSourceVal(filter);
			};

			editor.setSourceEditorValue = function (value) {
				setSourceVal(value.replaceAll(/\[tab\]/, '\t'));
			};

			// Override maximize routine so that we can keep the toolbar visible.
			let maximizeScrollPosition;
			editor.maximize = function (maximize) {
				const maximizeSize = 'sceditor-maximize';

				if (maximize === undefined) {
					return editorContainer.classList.contains(maximizeSize);
				}

				maximize = !!maximize;

				if (maximize) {
					maximizeScrollPosition = window.pageYOffset;
				}

				document.documentElement.classList.toggle(maximizeSize, maximize);
				document.body.classList.toggle(maximizeSize, maximize);
				editorContainer.classList.toggle(maximizeSize, maximize);

				const toolbar = this.opts.toolbarContainer;
				const picker = toolbar.nextSibling;

				// Move them to the right places.
				if (maximize) {
					editorContainer.prepend(toolbar, picker);
				} else {
					editorContainer.before(toolbar, picker);
				}

				if (!maximize) {
					window.scrollTo(0, maximizeScrollPosition);
				}

				return editor;
			};

			// Custom insert function that applies advanced cursor/selection logic
			const sourceEditorInsertText = editor.sourceEditorInsertText;
			editor.sourceEditorInsertText = function (text, endText) {
				const startPos  = sourceEditor.selectionStart;
				const endPos    = sourceEditor.selectionEnd;

				sourceEditorInsertText(text, endText);

				if (endText) {
					const cursor = startPos + text.length;
					const length = endPos - startPos;
					sourceEditor.setSelectionRange(cursor, cursor + length);
				}
			};

			const wysiwygBody = editor.getBody();
			const autofocus = function (focusEnd) {
				if (editor.sourceMode()) {
					const txtPos = focusEnd ? sourceEditor.value.length : 0;
					sourceEditor.setSelectionRange(txtPos, txtPos);
					editor.focus();

					return;
				}

				let node = wysiwygBody.firstChild;

				if (focusEnd) {
					while (node.lastChild) {
						node = node.lastChild;

						// Should place the cursor before the last <br>
						if (node.nodeName === 'BR' && node.previousSibling) {
							node = node.previousSibling;
						}
					}
				}

				const range = wysiwygBody.ownerDocument.createRange();

				if (!sceditor.dom.canHaveChildren(node)) {
					range.setStartBefore(node);

					if (focusEnd) {
						range.setStartAfter(node);
					}
				} else {
					range.selectNodeContents(node);
				}

				range.collapse(!focusEnd);
				const rangeHelper = editor.getRangeHelper();
				rangeHelper.selectRange(range);

				if (focusEnd) {
					const doc = wysiwygEditor.contentDocument;
					const scrollEl = doc.documentElement;
					scrollEl.scrollTop = wysiwygBody.scrollHeight;
				}

				editor.focus();
			};

			// Intercept this when called from the pageshow event to rerun
			// autofocus because all the nodes in the editor have been rewritten.
			const valFn = editor.val;
			editor.val = function (val, filter) {
				if (typeof val !== 'string') {
					return this.inSourceMode() ?
						this.getSourceEditorValue(false) :
						this.getWysiwygEditorValue(filter);
				}

				valFn(val, filter);

				if (val === this.opts.original.value && this.opts.autofocusOverride) {
					autofocus(!!this.opts.autofocusEnd);
				}

				return this;
			};
		};
	};

	const setCustomTextualCommands = cmds => {
		for (let c in cmds) {
			const cmd = cmds[c];
			const obj = {
				tooltip: cmd.description || c
			};
			if (!sceditor.commands[c] && cmd.before) {
				obj.exec = function() {
					this.insertText(cmd.before, cmd.after || '');
				};
				obj.txtExec = [cmd.before, cmd.after || ''];
			}
			sceditor.command.set(c, obj);
		}
	};

	const createFn = sceditor.create;
	sceditor.create = (textarea, options, bbcContainer, smileyContainer) => {
		setCustomTextualCommands(options.customTextualCommands);

		// Store the original textarea so that the submit shortcut works.
		options.original = textarea;

		// Override the default autofocus feature since it runs a little too early.
		options.autofocusOverride = options.autofocus;
		options.autofocus = false;

		if (typeof bbcContainer === 'string')
			options.toolbarContainer = document.getElementById(bbcContainer);

		if (typeof smileyContainer === 'string')
			options.smileyContainer = document.getElementById(smileyContainer);

		if (bbcContainer === true || !options.toolbarContainer) {
			options.toolbarContainer = document.createElement("div");
			textarea.before(options.toolbarContainer);
		} else {
			options.toolbar = '';
		}

		if (smileyContainer === true || !options.smileyContainer) {
			options.smileyContainer = document.createElement("div");
			textarea.before(options.smileyContainer);
		} else {
			options.emoticons = {};
		}

		textarea.value = textarea.value.replaceAll(/\t/, '[tab]');

		// Call the original create function
		createFn(textarea, options);
		bindEditorAccessKeys(textarea, sceditor.instance(textarea));

		textarea.value = textarea.value.replaceAll(/\[tab\]/, '\t');
	};
})(sceditor);

sceditor.command.set(
	'pre', {
		txtExec: ["[pre]", "[/pre]"],
		exec: function () {
			this.wysiwygEditorInsertHtml('<pre>', '</pre>');
		}
	}
).set(
	'link', {
		exec(caller) {
			const editor = this;

			editor.commands.link._dropDown(editor, caller, (url, text) => {
				if (!editor.getRangeHelper().selectedHtml() || text) {
					text = text || url;

					editor.wysiwygEditorInsertHtml(
						'<a data-type="url" href="' +
						sceditor.escapeEntities(url) + '">' +
						sceditor.escapeEntities(text, true) + '</a>'
					);
				} else {
					editor.wysiwygEditorInsertHtml(
						'<a data-type="url" href="' +
						sceditor.escapeEntities(url) + '">', '</a>'
					);
				}
			});
		}
	}
).set(
	'unlink', {
		state(parent) {
			if (this.inSourceMode()) {
				return 0;
			}

			const container = parent.parentNode;

			if (container.nodeType === Node.ELEMENT_NODE && container.nodeName === 'SPAN' && container.classList.contains('nolink')) {
				return 1;
			}

			if (container.nodeType !== Node.ELEMENT_NODE || container.nodeName !== 'A') {
				return -1;
			}

			return 0;
		},
		exec() {
			const rangeHelper = this.getRangeHelper();
			const container = rangeHelper.parentNode().parentNode;

			if (
				container.nodeType === Node.ELEMENT_NODE
				&& container.nodeName === 'A'
			) {
				const containerParent = container.parentNode;
				const caretPos = rangeHelper.selectedRange().startOffset;

				const url = container.textContent;
				container.replaceWith(url);
				containerParent.normalize();

				rangeHelper.selectOuterText(0, url.length);
				this.insert('[nolink]', '[/nolink]');
			} else if (
				container.nodeType === Node.ELEMENT_NODE
				&& container.nodeName === 'SPAN'
				&& container.classList.contains('nolink')
			) {
				const containerParent = container.parentNode;
				const caretPos = rangeHelper.selectedRange().startOffset;

				const url = container.textContent;
				container.replaceWith(url);
				containerParent.normalize();

				const bbc_tag = autolinker_regexes.get('email').test(url) ? 'email' : (url.startsWith(smf_scripturl) ? 'iurl' : 'url');

				rangeHelper.selectOuterText(0, url.length);

				if (autolinker_regexes.get('naked_domain').test(url)) {
					this.insert('[' + bbc_tag + '="//' + url + '"]', '[/' + bbc_tag + ']');
				} else {
					this.insert('[' + bbc_tag + ']', '[/' + bbc_tag + ']');
				}
			}
		},
		txtExec() {
			let caretPos = this.sourceEditorCaret().start;
			const val = this.val();
			const valBefore = val.substring(0, caretPos);
			const valAfter = val.substring(caretPos);

			const urlBbcBefore = new RegExp('\\[(i?url|email)([^\\]]*)\\]([^\\[\\]\\s]*)$', 'i');
			const urlBbcAfter = new RegExp('^([^\\[\\]\\s]*)\\[\\/(i?url|email)\\]', 'i');
			const nolinkBbcBefore = new RegExp('\\[nolink\\]([^\\[]|\\[(?!/?nolink))*$', 'im');
			const nolinkBbcAfter = new RegExp('^([^\\]]|(?<!nolink)\\])*\\[\\/nolink\\]', 'im');

			if (valBefore.match(nolinkBbcBefore) && valAfter.match(nolinkBbcAfter)) {
				const before = nolinkBbcBefore.exec(valBefore);
				const after = nolinkBbcAfter.exec(valAfter);

				const beforePos = caretPos - before[0].length;

				let possibleUrl = before[0] + after[0];
				possibleUrl = possibleUrl.substring(8, possibleUrl.length - 9);

				for (const [name, regex] of autolinker_regexes.entries()) {
					if (name.startsWith('keypress_') || name.startsWith('paste_')) {
						continue;
					}

					// Ensure the search always starts from the beginning.
					regex.lastIndex = 0;

					let found = false;
					let url = regex.exec(possibleUrl);

					if (url !== null) {
						this.val(val.replace(before[0] + after[0], url[0]));

						this.sourceEditorCaret({start: caretPos - before[0].length, end: caretPos - before[0].length + url[0].length});

						const bbc_tag = name.endsWith('email') ? 'email' : possibleUrl.startsWith(smf_scripturl) ? 'iurl' : 'url';

						if (name.endsWith('naked_domain')) {
							this.insert('[' + bbc_tag + '="//' + url[0] + '"]', '[/' + bbc_tag + ']');
						} else {
							this.insert('[' + bbc_tag + ']', '[/' + bbc_tag + ']');
						}

						break;
					}
				}
			} else if (valBefore.match(urlBbcBefore) && valAfter.match(urlBbcAfter)) {
				const before = urlBbcBefore.exec(valBefore);
				caretPos = caretPos - (before[1].length + before[2].length - 6);

				this.val(valBefore.replace(urlBbcBefore, '[nolink]$3') + valAfter.replace(urlBbcAfter, '$1[/nolink]'));

				this.sourceEditorCaret({start: caretPos, end: caretPos});
			} else {
				for (const [name, regex] of autolinker_regexes.entries()) {
					if (name.startsWith('keypress_') || name.startsWith('paste_')) {
						continue;
					}

					// Ensure the search always starts from the beginning.
					regex.lastIndex = 0;

					let found = false;
					let url = regex.exec(val);

					while (url !== null) {
						if (regex.lastIndex < caretPos) {
							url = regex.exec(val);
						} else if (url.index > caretPos) {
							break;
						} else {
							found = true;
							break;
						}
					}

					if (found) {
						// Wrap in nolink tags.
						this.sourceEditorCaret({start: url.index, end: regex.lastIndex});
						this.insert('[nolink]', '[/nolink]');

						// Bump the caret along by the length of the opening tag.
						this.sourceEditorCaret({start: caretPos + 8, end: caretPos + 8});

						// Don't try any more regular expressions.
						break;
					}
				}
			}
		},
	}
).set(
	'bulletlist', {
		txtExec(caller, selected) {
			if (selected)
				this.insertText(
					'[list]\n[li]' +
					selected.split(/\r?\n/).join('[/li]\n[li]') +
					'[/li]\n[/list]'
				);
			else
				this.insertText('[list]\n[li]', '[/li]\n[li][/li]\n[/list]');
		}
	}
).set(
	'orderedlist', {
		txtExec(caller, selected) {
			if (selected)
				this.insertText(
					'[list type=decimal]\n[li]' +
					selected.split(/\r?\n/).join('[/li]\n[li]') +
					'[/li]\n[/list]'
				);
			else
				this.insertText('[list type=decimal]\n[li]', '[/li]\n[li][/li]\n[/list]');
		}
	}
).set(
	'floatleft', {
		txtExec: ["[float=left max=45%]", "[/float]"],
		exec: function () {
			this.wysiwygEditorInsertHtml('<div class="floatleft">', '</div>');
		}
	}
).set(
	'floatright', {
		txtExec: ["[float=right max=45%]", "[/float]"],
		exec: function () {
			this.wysiwygEditorInsertHtml('<div class="floatright">', '</div>');
		}
	}
);

sceditor.command.set(
	'heading', {
		_dropDown: function (editor, caller, callback) {
			var	content = document.createElement('div');

			for (var i = 1; i <= 6; i++) {
				let opt = document.createElement('a');
				opt.href = '#',
				opt.dataset.tag = 'h' + i;
				opt.innerText = 'H' + i;
				opt.style.display = 'block';
				opt.classList.add('bbc_h' + i);
				content.appendChild(opt);
			}

			if (!editor.sourceMode()) {
				let opt = document.createElement('a');
				opt.href = '#',
				opt.dataset.tag = '';
				opt.innerText = "\u2014";
				opt.style.display = 'block';
				content.appendChild(opt);
			}

			for (const elem of content.querySelectorAll("a")) {
				elem.addEventListener("click", function (e) {
					callback(elem.dataset.tag);
					editor.closeDropDown(true);
					e.preventDefault();
				});
			}

			editor.createDropDown(caller, 'item-picker', content);
		},
		state: function (parent, firstBlock) {
			return sceditor.dom.closest(this.currentNode(), 'h1, h2, h3, h4, h5, h6') ? 1 : 0;
		},
		txtExec: function (caller) {
			var editor = this;

			editor.commands.heading._dropDown(editor, caller, function (tag) {
				editor.insert('[' + tag + ']', '[/' + tag + ']');
			});
		},
		exec: function (caller) {
			var editor = this;

			editor.commands.heading._dropDown(editor, caller, function (tag) {
				const rangeHelper = editor.getRangeHelper();
				const container = rangeHelper.parentNode().parentNode.closest('h1, h2, h3, h4, h5, h6');

				if (!container) {
					return;
				}

				if (
					container.nodeType === Node.ELEMENT_NODE
					&& container.nodeName.match(/H[1-6]/)
				) {
					const content = container.innerHTML;
					let newElement = document.createElement(tag.match(/h[1-6]/) ? tag : 'p');
					newElement.innerHTML = content;
					container.replaceWith(newElement);
					container.parentNode.normalize();
					const range = rangeHelper.selectedRange();
					range.setStartAfter(newElement);
					rangeHelper.selectRange(range);
				} else if (tag.match(/h[1-6]/)) {
					editor.insert('[' + tag + ']', '[/' + tag + ']');
				}
			});
		},
	}
);

sceditor.command.set(
	'youtube', {
		exec: function (caller) {
			const editor = this;

			editor.commands.youtube._dropDown(editor, caller, function (id, start) {
				if (typeof start !== "undefined" && start > 0) {
					editor.wysiwygEditorInsertHtml('<div class="videocontainer"><div><iframe frameborder="0" allowfullscreen src="https://www.youtube-nocookie.com/embed/' + id + '?wmode=opaque&start=' + start + '" data-youtube-id="' + id + '" data-start="' + start + '" loading="lazy"></iframe></div></div>');
				} else {
					editor.wysiwygEditorInsertHtml('<div class="videocontainer"><div><iframe frameborder="0" allowfullscreen src="https://www.youtube-nocookie.com/embed/' + id + '?wmode=opaque" data-youtube-id="' + id + '" loading="lazy"></iframe></div></div>');
				}
			});
		},
		txtExec: function (caller) {
			const editor = this;

			editor.commands.youtube._dropDown(
				editor,
				caller,
				function (id, start) {
					if (typeof start !== "undefined" && start > 0) {
						editor.insertText('[youtube start=' + start + ']' + id + '[/youtube]');
					} else {
						editor.insertText('[youtube]' + id + '[/youtube]');
					}

				}
			);
		}
	}
).set(
	'color', {
		_dropDown(editor, caller, callback)
		{
			const content = document.createElement('div');

			for (const [color, name] of editor.opts.colors)
			{
				const link = document.createElement('a');
				const span = document.createElement('span');
				link.setAttribute('data-color', color);
				link.textContent = name;
				span.style.backgroundColor = color;
				link.addEventListener('click', function (e) {
					callback(this.getAttribute('data-color'));
					editor.closeDropDown(true);
					e.preventDefault();
				});
				link.appendChild(span);
				content.appendChild(link);
			}

			editor.createDropDown(caller, 'item-picker', content);
		}
	}
).set(
	'size', {
		_dropDown(editor, caller, callback)
		{
			const content = document.createElement('div');

			for (let i = 1; i <= 7; i++)
			{
				const link = document.createElement('a');
				link.setAttribute('data-size', i);
				link.textContent = i;
				link.addEventListener('click', function (e) {
					callback(this.getAttribute('data-size'));
					editor.closeDropDown(true);
					e.preventDefault();
				});
				content.appendChild(link);
				link.style.fontSize = i * 6 + 'px';
			}

			editor.createDropDown(caller, 'item-picker', content);
		}
	}
).set(
	'email', {
		exec: function (caller)
		{
			var editor = this;

			editor.commands.email._dropDown(
				editor,
				caller,
				function (email, text)
				{
					if (!editor.getRangeHelper().selectedHtml() || text)
						editor.wysiwygEditorInsertHtml(
							'<a data-type="email" href="' +
							'mailto:' + sceditor.escapeEntities(email) + '">' +
								sceditor.escapeEntities(text || email) +
							'</a>'
						);
					else
						// Can't just use `editor.execCommand('createlink', email)`
						// because we need to set a custom attribute.
						editor.wysiwygEditorInsertHtml(
							'<a data-type="email" href="mailto:' +
							sceditor.escapeEntities(email) + '">', '</a>'
						);
				}
			);
		},
	}
).set(
	'image', {
		exec(caller) {
			const editor = this;

			editor.commands.image._dropDown(
				editor,
				caller,
				'',
				(url, width, height) => {
					const attrs = ['src="' + sceditor.escapeEntities(url) + '"'];

					if (width)
						attrs.push('width="' + sceditor.escapeEntities(width, true) + '"');

					if (height)
						attrs.push('height="' + sceditor.escapeEntities(height, true) + '"');

					editor.wysiwygEditorInsertHtml(
						'<img ' + attrs.join(' ') + '>'
					);
				}
			);
		}
	}
);

sceditor.command.set(
	'tt', {
		state: function (parent, firstBlock) {
			if (this.inSourceMode()) {
				return 0;
			}

			let currNode = sceditor.dom.closest(this.currentNode(), 'font');

			if (!currNode) {
				return 0;
			}

			let font = currNode.getAttribute('face');

			return (font === 'monospace') ? 1 : 0;
		},
		exec: function(caller) {
			let currNode = sceditor.dom.closest(this.currentNode(), 'font');

			if (!currNode) {
				this.execCommand('fontname', 'monospace');
			} else {
				let font = currNode.getAttribute('face');

				if (font === 'monospace') {
					this.execCommand('removeFormat');
				} else {
					this.execCommand('fontname', 'monospace');
				}
			}
		},
		txtExec: function(caller) {
			this.insert('[tt]', '[/tt]');
		}
	}
);

sceditor.command.set(
	'details', {
		_dropDown: function (editor, caller, callback) {
			const input_wrapper = document.createElement('div');
			const label = document.createElement('label');
			label.innerText = editor._('summaryPrompt');
			const input = document.createElement('input');
			input.type = 'text';
			input.id = 'summary';
			input.value = editor._('spoiler');
			input_wrapper.appendChild(label);
			input_wrapper.appendChild(input);

			const button_wrapper = document.createElement('div');
			const button = document.createElement('input');
			button.type = 'button';
			button.className = 'button';
			button.value = editor._('Insert');
			button_wrapper.appendChild(button);

			const content = document.createElement('div');
			content.appendChild(input_wrapper);
			content.appendChild(button_wrapper);

			button.addEventListener("click", function (e) {
				callback(input.value);
				editor.closeDropDown(true);
				e.preventDefault();
			});

			editor.createDropDown(caller, 'details-panel', content);
		},
		exec: function(caller) {
			var editor = this;

			editor.commands.details._dropDown(editor, caller, function (summary) {
				summary = summary.replace('"', '\\"');

				// If no summary was provided, use a default value.
				if (summary.length < 1) {
					summary = editor._('spoiler');
				}

				editor.insert('[details summary="' + summary + '"]', '[/details]');
			});
		},
		txtExec: function(caller) {
			var editor = this;

			editor.commands.details._dropDown(editor, caller, function (summary) {
				summary = summary.replace('"', '\\"');

				if (summary.length < 1) {
					summary = editor._('spoiler');
					return;
				}

				editor.insert('[details summary="' + summary + '"]', '[/details]');
			});
		}
	}
);

sceditor.command.set(
	'spoiler', {
		state: function (parent, firstBlock) {
			if (this.inSourceMode()) {
				return 0;
			}

			return sceditor.dom.closest(this.currentNode(), '.bbc_inline_spoiler') ? 1 : 0;
		},
		exec: function(caller) {
			// If we are currently inside an inline spoiler span, remove it.
			const spoilerElement = sceditor.dom.closest(this.currentNode(), '.bbc_inline_spoiler');

			if (spoilerElement) {
				const rangeHelper = this.getRangeHelper();
				rangeHelper.insertMarkers();
				rangeHelper.saveRange();
				spoilerElement.insertAdjacentHTML('beforebegin', spoilerElement.innerHTML);
				rangeHelper.restoreRange();
				spoilerElement.remove();
				return;
			}

			// Otherwise, insert it.
			this.insert('[spoiler]', '[/spoiler]');
		},
		txtExec: function(caller) {
			this.insert('[spoiler]', '[/spoiler]');
		}
	}
);

let itemCodes = [
	['*', 'disc'],
	['@', 'disc'],
	['+', 'square'],
	['x', 'square'],
	['o', 'circle'],
	['O', 'circle'],
	['0', 'circle'],
];
for (const [code, attr] of itemCodes)
{
	sceditor.formats.bbcode.set(code, {
		tags: {
			li: {
				'data-itemcode': [code]
			}
		},
		isInline: false,
		closedBy: ['/ul', '/ol', '/list', 'li', '*', '@', '+', 'x', '0', 'o', 'O'],
		excludeClosing: true,
		html: '<li type="' + attr + '" data-itemcode="' + code + '">{0}</li>',
		format: '[' + code + ']{0}',
	});
}

// This pseudo-BBCode exists solely to convince SCEditor not to delete tab characters.
sceditor.formats.bbcode.set(
	'tab', {
		tags: {
			span: {
				class: 'tab'
			}
		},
		allowsEmpty: true,
		isSelfClosing: true,
		isInline: true,
		format: '\t',
		html: '<span style="white-space: pre;" class="tab">\t</span>'
	}
);

sceditor.formats.bbcode.set(
	'abbr', {
		tags: {
			abbr: {
				title: null
			}
		},
		format(element, content) {
			return '[abbr=' + element.getAttribute('title') + ']' + content + '[/abbr]';
		},
		html: '<abbr title="{defaultattr}">{0}</abbr>'
	}
).set(
	'list', {
		breakStart: true,
		isInline: false,
		// allowedChildren: ['*', 'li'], // Disabled for SCE 2.1.2 because it triggers a bug with inserting extra line breaks
		html(element, {type}, content) {
			let style = '';
			let code = 'ul';
			const olTypes = ['decimal', 'decimal-leading-zero', 'lower-roman', 'upper-roman', 'lower-alpha', 'upper-alpha', 'lower-greek', 'upper-greek', 'lower-latin', 'upper-latin', 'hebrew', 'armenian', 'georgian', 'cjk-ideographic', 'hiragana', 'katakana', 'hiragana-iroha', 'katakana-iroha'];

			if (type) {
				style = ' style="list-style-type: ' + type + '"';

				if (olTypes.includes(type))
					code = 'ol';
			}
			else
				style = ' style="list-style-type: disc"';

			return '<' + code + style + '>' + content + '</' + code + '>';
		}
	}
).set(
	'ul', {
		tags: {
			ul: null
		},
		breakStart: true,
		isInline: false,
		html: '<ul>{0}</ul>',
		format(element, content) {
			const type = element.getAttribute('type') || element.style.listStyleType;
			if (!type) {
				type = 'disc';
			}

			// Detect whether this list is nested inside another list.
			const parent = element.parentNode;
			const parentIsList = parent && parent.nodeName &&
				(parent.nodeName === 'UL' || parent.nodeName === 'OL');

			// Emit plain [list] only for top-level lists that have the default 'disc' type.
			if (type === 'disc' && !parentIsList) {
				return '[list]' + content + '[/list]';
			}

			return '[list type=' + type + ']' + content + '[/list]';
		}
	}
).set(
	'ol', {
		tags: {
			ol: null
		},
		breakStart: true,
		isInline: false,
		html: '<ol>{0}</ol>',
		format(element, content) {
			const type = element.getAttribute('type') || element.style.listStyleType;
			if (!type || type === 'none') {
				type = 'decimal';
			}

			// Detect whether this list is nested inside another list.
			const parent = element.parentNode;
			const parentIsList = parent && parent.nodeName &&
				(parent.nodeName === 'UL' || parent.nodeName === 'OL');

			// Emit plain [list] only for top-level ordered lists with default 'decimal' type.
			if (type === 'decimal' && !parentIsList) {
				return '[list]' + content + '[/list]';
			}

			return '[list type=' + type + ']' + content + '[/list]';
		}
	}
).set(
	'li', {
		tags: {
			li: null
		},
		isInline: false,
		closedBy: ['/ul', '/ol', '/list', 'li', '*', '@', '+', 'x', 'o', 'O', '0'],
		html: '<li data-itemcode="li">{0}</li>',
		format(element, content) {
			let token = 'li';
			const tok = element.getAttribute('data-itemcode');
			const allowedTokens = ['li', '*', '@', '+', 'x', 'o', 'O', '0'];

			if (tok && allowedTokens.includes(tok))
				token = tok;

			return '[' + token + ']' + content + (token === 'li' ? '[/' + token + ']' : '');
		},
	}
).set(
	'img', {
		tags: {
			img: {
				src: null
			}
		},
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		format(element, content) {
			// check if this is an emoticon image
			if (element.hasAttribute('data-sceditor-emoticon'))
				return content;

			// Is this an attachment?
			if (element.attr('data-attachment'))
			{
				attribs = " id=" + element.attr('data-attachment') + attribs;
				if (element.attr('data-type'))
					attribs += " type=" + element.attr('data-type');

				return '[attach' + attribs + ']' + element.attr('title') + '[/attach]';
			}
			else if (element.attr('title'))
				attribs += " title=" + element.attr('title');
			let attribs = '';
			const width = element.getAttribute('width') || element.style.width;
			const height = element.getAttribute('height') || element.style.height;

			if (width)
				attribs += " width=" + width;
			if (height)
				attribs += " height=" + height;
			if (element.alt)
				attribs += " alt=" + element.alt;
			if (element.title)
				attribs += " title=" + element.title;

			return '[img' + attribs + ']' + element.src + '[/img]';
		},
		html(token, {width, height, alt, title}, content) {
			let parts;
			let attribs = '';

			// handle [img width=340 height=240]url[/img]
			if (typeof width !== "undefined")
				attribs += ' width="' + width + '"';
			if (typeof height !== "undefined")
				attribs += ' height="' + height + '"';
			if (typeof alt !== "undefined")
				attribs += ' alt="' + alt + '"';
			if (typeof title !== "undefined")
				attribs += ' title="' + title + '"';

			return '<img' + attribs + ' src="' + content + '">';
		}
	}
).set(
	'attach', {
		tags: {
			img: {
				'data-attachment': null
			},
			a: {
				'data-attachment': null
			}
		},
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		format(el, content) {
			const dataAttachment = el.getAttribute('data-attachment');
			const widthAttr = el.getAttribute('width');
			const heightAttr = el.getAttribute('height');
			const alt = el.getAttribute('alt');
			const title = el.getAttribute('title');
			const styleWidth = el.style ? el.style.width : null;
			const styleHeight = el.style ? el.style.height : null;

			let attribs = '';
			let attachType;

			// Required attachment ID
			attribs += " id=" + dataAttachment;

			if (widthAttr || styleWidth)
				attribs += " width=" + (widthAttr || styleWidth);

			if (heightAttr || styleHeight)
				attribs += " height=" + (heightAttr || styleHeight);

			if (alt)
				attribs += " alt=" + alt;

			// Look up attachment type from global current_attachments (if defined)
			if (typeof current_attachments !== "undefined") {
				for (var i = 0; i < current_attachments.length; i++) {
					if (current_attachments[i].attachID == dataAttachment) {
						attachType = current_attachments[i].type;
						break;
					}
				}
			}

			// If this is an image and has a title, replace content with title
			if (title && attachType && attachType.indexOf("image") === 0) {
				content = title;
			}

			return '[attach' + attribs + ']' + content + '[/attach]';
		},
		html: function (token, attrs, content) {
			var parts,
				attribs = '',
				attach_type,
				index;

			// Handles SMF 2.1 final format
			if (typeof attrs.id !== "undefined")
				var id = attrs.id;
			// Handles format from SMF 2.1 betas
			else {
				var id = content;
				if (typeof attrs.name !== "undefined")
					content = attrs.name;
			}

			if (typeof current_attachments !== "undefined")
				for (index = 0; index < current_attachments.length; ++index) {
					if (current_attachments[index]['attachID'] == id) {
						attach_type = current_attachments[index]['type'];
						break;
					}
				}

			// If id is not an integer, bail out
			const num = Number(id);
			if (!Number.isFinite(num) || !Number.isInteger(num) || num <= 0) {
				attribs += ' id=' + id;
				if (typeof attrs.width !== "undefined")
					attribs += ' width=' + attrs.width;
				if (typeof attrs.height !== "undefined")
					attribs += ' height=' + attrs.height;
				if (typeof attrs.alt !== "undefined")
					attribs += ' alt=' + attrs.alt;

				return '[attach' + attribs + ']' + content + '[/attach]';
			}

			attribs += ' data-type="attachment" data-attachment="' + id + '"';
			if (typeof attrs.alt !== "undefined")
				attribs += ' alt="' + attrs.alt + '"';

			// Is this an image?
			if ((typeof attach_type !== "undefined" && attach_type.indexOf("image") === 0)) {
				attribs += ' title="' + content + '"';
				if (typeof attrs.width !== "undefined")
					attribs += ' width="' + attrs.width + '"';
				if (typeof attrs.height !== "undefined")
					attribs += ' height="' + attrs.height + '"';

				var contentUrl = smf_scripturl +'?action=dlattach;attach='+ id + ';type=preview;thumb';
				contentIMG = new Image();
					contentIMG.src = contentUrl;
			}

			// If not an image, show a boring ol' link
			if (typeof contentUrl === "undefined" || contentIMG.getAttribute('width') == 0)
				return '<a data-type="attach" href="' + smf_scripturl + '?action=dlattach;attach=' + id + ';type=preview;file"' + attribs + '>' + content + '</a>';
			// Show our purdy li'l picture
			else
				return '<img' + attribs + ' src="' + contentUrl + '">';
		}
	}
).set(
	'email', {
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		tags: {
			a: {
				'data-type': ['email']
			}
		},
		format: function (element, content)
		{
			if (decodeURI(element.href.substr(7)) === content) {
				return '[email]' + content + '[/email]';
			}

			return '[email=' + element.href.substr(7) + ']' + content + '[/email]';
		},
		html: function (token, attrs, content)
		{
			return '<a data-type="email" href="mailto:' + sceditor.escapeEntities(attrs.defaultattr || content, true) + '">' + content + '</a>';
		}
	}
);
sceditor.formats.bbcode.set(
	'url', {
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		format(element, content) {
			if (element.hasAttribute('data-type') && element.getAttribute('data-type') !== 'url')
				return content;

			if (element.href.replace(/\/$/, '') === content.replace(/\/$/, '')) {
				return '[url]' + content + '[/url]';
			}

			return '[url=' + element.href + ']' + content + '[/url]';
		},
		html(token, {defaultattr}, content) {
			return '<a data-type="url" href="' + (defaultattr || content) + '">' + content + '</a>';
		}
	}
).set(
	'iurl', {
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		tags: {
			a: {
				'data-type': ['iurl']
			}
		},
		format(element, content) {
			if (element.href.replace(/\/$/, '') === content.replace(/\/$/, '')) {
				return '[iurl]' + content + '[/iurl]';
			}

			return '[iurl=' + element.href + ']' + content + '[/iurl]';
		},
		html(token, {defaultattr}, content) {
			return '<a data-type="iurl" href="' + (defaultattr || content) + '">' + content + '</a>';
		}
	})
.set(
	'ftp', {
		tags: {
			a: {
				'data-type': ['ftp']
			}
		},
		allowsEmpty: true,
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		format({href}, content) {
			return (href == content ? '[ftp]' : '[ftp=' + href + ']') + content + '[/ftp]';
		},
		html(token, {defaultattr}, content) {
			return '<a data-type="ftp" href="' + (defaultattr || content) + '">' + content + '</a>';
		}
	}
);

// This pseudo-BBCode exists only to help the autolinker plugin.
sceditor.formats.bbcode.set(
	'nolink', {
		tags: {
			span: {
				'class': 'nolink'
			},
		},
		format: '[nolink]{0}[/nolink]',
		html: '<span class="nolink">{0}</span>'
	}
);

sceditor.formats.bbcode.set(
	'table', {
		breakStart: true,
		isHtmlInline: false,
		skipLastLineBreak: false,
	})
	.set('tr', {
		breakStart: true,
	})
	.set('pre', {
		tags: {
			pre: null
		},
		isBlock: true,
		format: '[pre]{0}[/pre]',
		html: '<pre>{0}</pre>'
	})
	.set('me', {
		tags: {
			div: {
				'data-name' : null
			}
		},
		isInline: false,
		format(element, content) {
			return '[me=' + element.getAttribute('data-name') + ']' + content.replace(element.getAttribute('data-name') + ' ', '') + '[/me]';
		},
		html: '<div class="meaction" data-name="{defaultattr}">* {defaultattr} {0}</div>'
	})
.set(
	'php', {
		tags: {
			span: {
				'class': 'phpcode'
			}
		},
		isInline: true,
		format: '[php]{0}[/php]',
		html: function (element, attrs, content) {
			// If the content contains multiple lines, format as a code block.
			if (/\n|<br[^>]*>/.test(content)) {
				return '<code data-name="' + this.opts.txtVars.code + '" data-title="PHP">' + content.replace('[', '&#91;').replaceAll(/\[tab\]/, '<span style="white-space: pre;" class="tab">\t</span>').replace(/^<br[^>]*>/, '').replace(/<br[^>]*>$/, '') + '</code>';
			}

			return '<span class="phpcode">' + content + '</span>';
		}
	}
);

sceditor.formats.bbcode.set(
	'tt', {
		tags: {
			font: {
				'face': 'monospace'
			}
		},
		format: '[tt]{0}[/tt]',
		html: '<font face="monospace">{0}</font>'
	}
);

sceditor.formats.bbcode.set(
	'code', {
		tags: {
			code: null,
			pre: {
				class: 'bbc_code'
			}
		},
		isInline: false,
		allowedChildren: ['#', '#newline'],
		format: function (element, content) {
			// The <pre> is only a wrapper; the inner <code> carries the title.
			if (element.tagName === 'PRE')
				return content;

			const title = sceditor.dom.attr(element, 'data-title');
			const from = title ? ' =' + title : '';

			return '[code' + from + ']' + content.replace('&#91;', '[') + '[/code]';
		},
		html(element, {defaultattr}, content) {
			const from = defaultattr ? ' data-title="' + defaultattr + '"'  : '';

			// A <pre> preserves the whitespace itself, so the line breaks no longer need trimming.
			return '<pre class="bbc_code"><code data-name="' + this.opts.txtVars.code + '"' + from + '>' + content.replace('[', '&#91;').replaceAll(/\[tab\]/, '<span style="white-space: pre;" class="tab">\t</span>') + '</code></pre>';
		}
	}
).set(
	'quote', {
		tags: {
			blockquote: null,
			cite: null
		},
		quoteType: sceditor.BBCodeParser.QuoteType.never,
		breakBefore: false,
		isInline: false,
		format(element, content) {
			let attrs = '';
			const author = element.getAttribute('data-author');
			const date = element.getAttribute('data-date');
			const link = element.getAttribute('data-link');

			// The <cite> contains only the graphic for the quote, so we can skip it
			if (element.tagName === 'CITE')
				return '';

			if (author)
				attrs += ' author=' + author.php_unhtmlspecialchars();
			if (link)
				attrs += ' link=' + link;
			if (date)
				attrs += ' date=' + date;

			return '[quote' + attrs + ']' + content + '[/quote]';
		},
		html(element, attrs, content) {
			let attr_author = '';
			let author = '';
			let attr_date = '';
			let sDate = '';
			let attr_link = '';
			let link = '';

			if (attrs.author || attrs.defaultattr)
			{
				attr_author = attrs.author || attrs.defaultattr;
				author = bbc_quote_from + ': ' + attr_author;
			}

			if (attrs.link)
			{
				attr_link = attrs.link;
				link = attr_link.substr(0, 7) == 'http://' ? attr_link : smf_prepareScriptUrl(smf_scripturl) + attr_link;
				author = '<a href="' + link + '">' + (author || bbc_quote_from + ': ' + link) + '</a>';
			}

			if (attrs.date)
			{
				attr_date = attrs.date;
				sDate = '<date timestamp="' + attr_date + '">' + new Date(attr_date * 1000).toLocaleString() + '</date>';

				if (author !== '')
					author += ' ' + bbc_search_on;
			}

			return '<blockquote data-author="' + attr_author + '" data-date="' + attr_date + '" data-link="' + attr_link + '"><cite>' + (author || bbc_quote) + ' ' + sDate + '</cite>' + content + '</blockquote>';
		}
	}
).set(
	'font', {
		format: function (element, content) {
			var element = $(element);
			var font;

			// Get the raw font value from the DOM
			if (!element.is('font') || !(font = element.attr('face'))) {
				font = element.css('font-family');
			}

			// Strip all quotes
			font = font.replace(/['"]/g, '');

			// To make [tt] work, we need to add an exception to the [font] BBC.
			if (font === 'monospace') {
				return content;
			}

			return '[font=' + font + ']' + content + '[/font]';
		}
	}
).set(
	'member', {
		isInline: true,
		tags: {
			a: {
				'data-mention': null
			}
		},
		format: function (element, content) {
			return '[member='+ $(element).attr('data-mention') +']'+ content.replace('@','') +'[/member]';
		},
		html: function (token, attrs, content) {
			if (typeof attrs.defaultattr === "undefined" || attrs.defaultattr.length === 0)
				attrs.defaultattr = content;

			return '<a href="' + smf_scripturl +'?action=profile;u='+ attrs.defaultattr + '" class="mention" data-type="mention" data-mention="'+ attrs.defaultattr + '">@'+ content.replace('@', '') +'</a>';
		}
	}
).set(
	'float', {
		tags: {
			div: {
				"class": ["floatleft", "floatright"],
			},
		},
		isInline: false,
		skipLastLineBreak: true,
		format: function (element, content) {
			var element = $(element);
			if (!element.css('float'))
				return content;

			side = (element[0].className == 'floatleft' ? 'left' : 'right');
			max = ' max=' + (element.css('max-width') != "none" ? element.css('max-width') : '45%');

			return '[float=' + side + max + ']' + content + '[/float]';
		},
		html: function (token, attrs, content) {
			if (typeof attrs.defaultattr === "undefined")
				return content;

			floatclass = attrs.defaultattr.indexOf('left') == 0 ? 'floatleft' : 'floatright';
			style = typeof attrs.max !== "undefined" ? ' style="max-width:' + attrs.max + (+attrs.max === parseInt(attrs.max) ? 'px' : '') + ';"' : '';

			return '<div class="' + floatclass + '"' + style + '>' + content + '</div>';
		}
	}
).set(
	'youtube', {
		allowsEmpty: true,
		tags: {
			div: {
				class: 'videocontainer'
			}
		},
		isInline: false,
		skipLastLineBreak: true,
		format: function (element, content) {
			const
				iframe = $(element).find('iframe'),
				youtube_id = iframe.data('youtube-id');
			let attribs = '';

			if (iframe.attr('data-start')) {
				attribs += " start=" + iframe.attr('data-start');
			}

			if (typeof youtube_id !== "undefined")
				return '[youtube' + attribs + ']' + youtube_id + '[/youtube]';
			else
				return content;
		},
		html: function (token, attrs, content) {
			const
				id_match = /^[a-zA-Z0-9_\-]{11}$/g,
				start = typeof attrs.start !== "undefined" ? attrs.start : 0;
			let attribs = '';

			if (content.match(id_match) === null || (start.length > 0 && !$.isNumeric(start) || Math.floor(start) != +start || +start <= 0)) {
				if (attrs.start !== "undefined") {
					attribs += " start=" + attrs.start;
				}

				return '[youtube' + attribs + ']' + content + '[/youtube]';
			}

			if (attrs.start !== "undefined") {
				return '<div class="videocontainer"><div><iframe frameborder="0" src="https://www.youtube-nocookie.com/embed/{0}?wmode=opaque&start=' + attrs.start + '" data-youtube-id="' + content + '" data-start="' + attrs.start + '" loading="lazy" allowfullscreen></iframe></div></div>'
			}
			else {
				return '<div class="videocontainer"><div><iframe frameborder="0" src="https://www.youtube-nocookie.com/embed/{0}?wmode=opaque" data-youtube-id="' + content + '" loading="lazy" allowfullscreen></iframe></div></div>'
			}
		}
	}
);

sceditor.formats.bbcode.set(
	'h1', {
		tags: {
			h1: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h1]{0}[/h1]',
		html: '<h1>{0}</h1>'
	}
);
sceditor.formats.bbcode.set(
	'h2', {
		tags: {
			h2: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h2]{0}[/h2]',
		html: '<h2>{0}</h2>'
	}
);
sceditor.formats.bbcode.set(
	'h3', {
		tags: {
			h3: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h3]{0}[/h3]',
		html: '<h3>{0}</h3>'
	}
);
sceditor.formats.bbcode.set(
	'h4', {
		tags: {
			h4: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h4]{0}[/h4]',
		html: '<h4>{0}</h4>'
	}
);
sceditor.formats.bbcode.set(
	'h5', {
		tags: {
			h5: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h5]{0}[/h5]',
		html: '<h5>{0}</h5>'
	}
);
sceditor.formats.bbcode.set(
	'h6', {
		tags: {
			h6: null,
		},
		isInline: false,
		skipLastLineBreak: true,
		format: '[h6]{0}[/h6]',
		html: '<h6>{0}</h6>'
	}
);

sceditor.formats.bbcode.set(
	'nobbc', {
		tags: {
			span: {
				class: 'nobbc',
			},
			div: {
				class: 'nobbc',
			},
		},
		format: function (element, content) {
			if (!content.includes('[nobbc]')) {
				content = '[nobbc]' + content;
			}

			if (!content.includes('[/nobbc]')) {
				content = content + '[/nobbc]';
			}

			return content;
		},
		html: function (token, attrs, content) {
			let tag;

			if (content.includes("\n")) {
				tag = 'div';
			} else {
				tag = 'span';
			}

			return '<' + tag + ' class="nobbc">[nobbc]' + content + '[/nobbc]</' + tag + '>';
		},
		allowedChildren: ['#']
	}
);

sceditor.formats.bbcode.set(
	'details', {
		tags: {
			details: null,
			summary: null,
		},
		format: function (element, content) {
			const elem = $(element)[0];

			if ($(elem)[0].tagName.toLowerCase() === 'summary') {
				return '';
			}

			if ($(elem)[0].tagName.toLowerCase() === 'details') {
				const summary = $(elem).children('summary') ? $(elem).children('summary').text().replace('"', '\\"') : Object.values(sceditor.locale)[0].details;

				return '[details summary="' + summary + '"]' + content + '[/details]'
			}
		},
		html: function (token, attrs, content) {
			const summary = typeof attrs.summary === "undefined" ? Object.values(sceditor.locale)[0].details : attrs.summary.replace('"', '\\"');

			content = content.replace(/^<br ?\/?>/, '').replace(/<br ?\/?>$/, '');

			return '<details open class="bbc_details"><summary class="bbc_summary">' + summary + '</summary><div class="bbc_details_content">' + content + '</div></details>';
		},
		allowsEmpty: true,
		isInline: false,
		breakEnd: true,
		breakAfter: true,
		quoteType: sceditor.BBCodeParser.QuoteType.always,
	}
);

sceditor.formats.bbcode.set(
	'spoiler', {
		tags: {
			span: {
				class: 'bbc_inline_spoiler',
			},
		},
		format: '[spoiler]{0}[/spoiler]',
		html: function (token, attrs, content) {
			// If we find something like `[spoiler="foo"]bar[/spoiler]`, turn
			// it into a details element.
			if (
				typeof attrs.defaultattr !== "undefined"
				|| typeof attrs.text !== "undefined"
				|| /<br ?\/?>/.test(content)
			) {
				const summary = typeof attrs.defaultattr !== "undefined" ? attrs.defaultattr.replace('"', '\\"') : (typeof attrs.text !== "undefined" ? attrs.text.replace('"', '\\"') : Object.values(sceditor.locale)[0].spoiler);

				content = content.replace(/^<br ?\/?>/, '').replace(/<br ?\/?>$/, '');

				return '<details open class="bbc_details"><summary class="bbc_summary">' + summary + '</summary><div class="bbc_details_content">' + content + '</div></details>';
			}

			return '<span class="bbc_inline_spoiler">' + content + '</span>';
		},
		skipLastLineBreak: true,
		isInline: true,
		allowsEmpty: true,
	}
);