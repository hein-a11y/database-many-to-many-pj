(() => {
  // Progressive enhancement fallback for Invoker Commands (`command="show-modal"`).
  if (!('commandForElement' in HTMLButtonElement.prototype)) {
    for (const btn of document.querySelectorAll('[data-open-dialog]')) {
      btn.addEventListener('click', () => {
        const dialogId = btn.getAttribute('data-open-dialog');
        const dialog = dialogId ? document.getElementById(dialogId) : null;
        if (dialog && typeof dialog.showModal === 'function') {
          dialog.showModal();
        }
      });
    }
  }

  // Fallback for `<dialog closedby="any">` on browsers without native support.
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => {
        pressedOutside = isOutside(e, dialog);
      });
      dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e, dialog)) {
          dialog.close();
        }
      });
    }
  }

  // Tag deletion modal wiring on /tags.php
  const deleteTagDialog = document.getElementById('delete-tag-dialog');
  if (deleteTagDialog) {
    const labelTarget = deleteTagDialog.querySelector('[data-delete-tag-label]');
    const inputTarget = deleteTagDialog.querySelector('[data-delete-tag-input]');
    for (const btn of document.querySelectorAll('[data-delete-tag-id]')) {
      btn.addEventListener('click', () => {
        const tagId = btn.getAttribute('data-delete-tag-id') || '';
        const tagName = btn.getAttribute('data-delete-tag-name') || '';
        if (labelTarget) labelTarget.textContent = '#' + tagName;
        if (inputTarget) inputTarget.value = tagId;
        deleteTagDialog.showModal();
      });
    }
  }

  // Interactive tag editor on /editor.php
  const tagEditor = document.querySelector('[data-tag-editor]');
  if (tagEditor) {
    const input = tagEditor.querySelector('#tags-text');
    const preview = tagEditor.querySelector('[data-tag-chips-preview]');
    const toggleButtons = Array.from(tagEditor.querySelectorAll('[data-tag-toggle]'));

    const parseTags = (raw) => {
      const seen = new Set();
      const result = [];
      for (const part of raw.split(/[,、;\r\n]+/)) {
        const clean = part.trim().replace(/^[#＃]+/, '').replace(/\s+/g, ' ').trim();
        if (!clean) continue;
        const key = clean.toLowerCase();
        if (seen.has(key)) continue;
        seen.add(key);
        result.push(clean);
      }
      return result;
    };

    const syncUI = () => {
      if (!input || !preview) return;
      const tags = parseTags(input.value);
      const lowerSet = new Set(tags.map((t) => t.toLowerCase()));

      preview.replaceChildren();
      for (const tag of tags) {
        const chip = document.createElement('span');
        chip.className = 'preview-chip';
        chip.textContent = '#' + tag;

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'preview-chip-remove';
        removeBtn.setAttribute('aria-label', `${tag} を解除`);
        removeBtn.textContent = '×';
        removeBtn.addEventListener('click', () => {
          const next = tags.filter((t) => t.toLowerCase() !== tag.toLowerCase());
          input.value = next.join(', ');
          syncUI();
        });

        chip.appendChild(removeBtn);
        preview.appendChild(chip);
      }

      for (const btn of toggleButtons) {
        const tagName = btn.getAttribute('data-tag-toggle') || '';
        const active = lowerSet.has(tagName.toLowerCase());
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      }
    };

    if (input) {
      input.addEventListener('input', syncUI);
      // Prevent accidental form submission when pressing Enter inside tag input (IME-safe).
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.isComposing) {
          e.preventDefault();
          const tags = parseTags(input.value);
          input.value = tags.join(', ');
          syncUI();
        }
      });
    }

    for (const btn of toggleButtons) {
      btn.addEventListener('click', () => {
        if (!input) return;
        const targetTag = btn.getAttribute('data-tag-toggle') || '';
        const tags = parseTags(input.value);
        const exists = tags.some((t) => t.toLowerCase() === targetTag.toLowerCase());
        const next = exists
          ? tags.filter((t) => t.toLowerCase() !== targetTag.toLowerCase())
          : [...tags, targetTag];
        input.value = next.join(', ');
        syncUI();
      });
    }

    syncUI();
  }

  // Route focus to first invalid field on submit
  const validateForm = document.querySelector('[data-validate-form]');
  if (validateForm) {
    validateForm.addEventListener('submit', (e) => {
      if (!validateForm.checkValidity()) {
        e.preventDefault();
        const firstInvalid = validateForm.querySelector(':invalid');
        if (firstInvalid && typeof firstInvalid.focus === 'function') {
          firstInvalid.focus();
        }
      }
    });
  }
})();
