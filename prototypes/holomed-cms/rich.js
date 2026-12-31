import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';

function internal(href) {
  if (typeof href !== 'string' || href.length > 512 || /%2f/i.test(href) ||
      !/^\/(?:(?:[a-zA-Z0-9-]|%[a-fA-F0-9]{2})+\/)*$/.test(href)) return false;
  try { return /^\/(?:[\p{L}\p{M}\p{N}-]+\/)*$/u.test(decodeURIComponent(href)); }
  catch { return false; }
}

const paths = {
  bold: 'M6 4h7a4 4 0 0 1 0 8H6zm0 8h8a4 4 0 0 1 0 8H6z',
  italic: 'M11 4h8M5 20h8M15 4 9 20',
  underline: 'M6 4v7a6 6 0 0 0 12 0V4M5 21h14',
  strike: 'M18 7c-.4-5-12-5-12 0 0 2 2 3 4 3.5M4 12h16M16 14c5 5-7 9-10 3',
  bulletList: 'M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1',
  orderedList: 'M10 6h11M10 12h11M10 18h11M3 5l2-1v6M3 14c0-2 4-2 3 1l-3 4h4',
  link: 'M10 14l4-4M7 10l-2 2a5 5 0 0 0 7 7l2-2M10 7l2-2a5 5 0 0 1 7 7l-2 2',
  undo: 'M4 4v6h6M4 10Q7 6 13 6a7 7 0 1 1-3 13',
  redo: 'M20 4v6h-6m6 0Q17 6 11 6a7 7 0 1 0 3 13'
};

// The page model stores paths from the site root, never a deployment prefix.
function read(editor) {
  const doc = editor.getJSON();
  function visit(node) {
    if (node.type === 'orderedList') {
      if (node.attrs?.start > 1) node.attrs = {start: node.attrs.start};
      else delete node.attrs;
    }
    node.marks?.forEach(mark => {
      if (mark.type === 'link') mark.attrs = {href: mark.attrs.href};
    });
    node.content?.forEach(visit);
  }
  visit(doc);
  return doc;
}

export function create(el, doc, onUpdate) {
  const root = document.createElement('div');
  root.className = 'rr54';
  root.innerHTML = '<div class="rr54-tools" role="group" aria-label="Tekstopmaak"></div>' +
    '<div class="rr54-link" hidden role="group" aria-label="Interne link">' +
    '<label>Linktekst<input type="text" maxlength="160" autocomplete="off"></label>' +
    '<label>Paginapad<input type="text" maxlength="512" autocomplete="off" placeholder="/shop/" spellcheck="false"></label>' +
    '<div><button type="button" class="rr54-ok">Toepassen</button><button type="button" class="rr54-remove">Link wissen</button>' +
    '<button type="button" class="rr54-cancel">Annuleren</button></div>' +
    '<small role="alert"></small></div><div class="rr54-body"></div>';
  el.replaceChildren(root);
  const bar = root.querySelector('.rr54-tools');
  const box = root.querySelector('.rr54-link');
  const [label, url] = box.querySelectorAll('input');
  const error = box.querySelector('small');
  const remove = box.querySelector('.rr54-remove');
  const style = document.createElement('select');
  style.setAttribute('aria-label', 'Tekststijl');
  style.title = 'Tekststijl';
  style.innerHTML = '<option value="0">Tekst</option><option value="2">Kop 2</option><option value="3">Kop 3</option>';
  bar.append(style);

  const editor = new Editor({
    element: root.querySelector('.rr54-body'),
    injectCSS: false,
    content: doc,
    extensions: [StarterKit.configure({
      blockquote: false, code: false, codeBlock: false, horizontalRule: false,
      trailingNode: false,
      heading: {levels: [2, 3]},
      link: {
        openOnClick: false, autolink: false, linkOnPaste: false,
        isAllowedUri: internal,
        HTMLAttributes: {target: null, rel: null, class: null}
      }
    })],
    enableInputRules: false,
    enablePasteRules: false,
    editorProps: {
      attributes: {role: 'textbox', 'aria-label': 'Tekst bewerken', 'aria-multiline': 'true'},
      handleDOMEvents: {
        // Use the clipboard's text directly, before any HTML parser can load remote assets.
        paste(view, event) {
          event.preventDefault();
          const plain = event.clipboardData?.getData('text/plain');
          if (plain) view.pasteText(plain);
          return true;
        },
        drop(_view, event) { event.preventDefault(); return true; },
        dragover(_view, event) { event.preventDefault(); return true; },
        click(_view, event) {
          if (event.target.closest('a')) event.preventDefault();
          return false;
        }
      },
      handleKeyDown(_view, event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
          openLink();
          return true;
        }
        return false;
      }
    },
    onUpdate({editor: instance}) { onUpdate(read(instance)); }
  });

  function hideLink() { box.hidden = true; error.textContent = ''; }
  function finish() { hideLink(); editor.commands.focus(); }
  function openLink() {
    if (!box.hidden) return finish();
    const href = editor.getAttributes('link').href;
    if (href && editor.state.selection.empty) editor.commands.extendMarkRange('link');
    label.parentElement.hidden = !editor.state.selection.empty;
    label.value = '';
    url.value = href || '';
    remove.hidden = !href;
    box.hidden = false;
    (label.parentElement.hidden ? url : label).focus();
  }
  function applyLink() {
    const href = url.value.trim();
    const insert = !label.parentElement.hidden;
    if (insert && !label.value.trim()) {
      error.textContent = 'Geef de link een korte tekst.';
      label.focus();
      return;
    }
    if (!internal(href)) {
      error.textContent = 'Gebruik een intern pad met een slash aan beide kanten, zoals /nl/contact-nl/.';
      url.focus();
      return;
    }
    hideLink();
    const chain = editor.chain().focus();
    if (insert) chain.insertContent({type: 'text', text: label.value.trim(), marks: [{type: 'link', attrs: {href}}]}).unsetMark('link').run();
    else chain.setLink({href}).run();
  }
  box.querySelector('.rr54-ok').onclick = applyLink;
  box.querySelector('.rr54-cancel').onclick = finish;
  remove.onclick = () => { hideLink(); editor.chain().focus().extendMarkRange('link').unsetLink().run(); };
  box.onkeydown = event => {
    if (event.key === 'Escape' || (event.key === 'Enter' && event.target.tagName === 'INPUT')) {
      event.preventDefault();
      event.stopPropagation();
      if (event.key === 'Escape') finish(); else applyLink();
    }
  };
  editor.on('focus', hideLink);

  style.onchange = () => {
    hideLink();
    const chain = editor.chain().focus();
    if (style.value === '0') chain.setParagraph().run();
    else chain.setHeading({level: Number(style.value)}).run();
  };
  const buttons = new Map();
  for (const [name, title, action] of [
    ['bold', 'Vet', 'toggleBold'], ['italic', 'Cursief', 'toggleItalic'],
    ['underline', 'Onderstrepen', 'toggleUnderline'], ['strike', 'Doorhalen', 'toggleStrike'],
    ['bulletList', 'Opsomming', 'toggleBulletList'], ['orderedList', 'Nummering', 'toggleOrderedList'],
    ['link', 'Link bewerken'], ['undo', 'Ongedaan maken', 'undo'], ['redo', 'Opnieuw', 'redo']
  ]) {
    const button = document.createElement('button');
    button.type = 'button';
    button.title = title;
    button.setAttribute('aria-label', title);
    button.dataset.rr = name;
    button.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="' + paths[name] + '"/></svg>';
    button.onmousedown = e => e.preventDefault();
    button.onclick = () => {
      if (name === 'link') return openLink();
      hideLink();
      editor.chain().focus()[action]().run();
    };
    bar.append(button);
    buttons.set(name, button);
  }
  function sync() {
    style.value = String(editor.getAttributes('heading').level || 0);
    for (const [name, button] of buttons) {
      if (name === 'undo' || name === 'redo') button.disabled = !editor.can()[name]();
      else button.setAttribute('aria-pressed', String(editor.isActive(name)));
    }
  }
  editor.on('transaction', sync);
  sync();
  return {
    destroy() { editor.destroy(); root.remove(); },
    focus() { editor.commands.focus(); },
    getJSON() { return read(editor); }
  };
}
