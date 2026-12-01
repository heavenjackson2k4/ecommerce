const REGEX_SPECIAL_CHARS = /[.*+?^${}()|[\]\\]/g;
const DUPLICATE_NAME_MESSAGE = 'Vui lòng nhập thêm tên phân biệt với danh mục cha.';

function normalizeWhitespace(value) {
    return String(value ?? '')
        .normalize('NFC')
        .trim()
        .replace(/\s+/g, ' ');
}

function escapeRegExp(value) {
    return value.replace(REGEX_SPECIAL_CHARS, '\\$&');
}

function buildPrefixPattern(normalizedPrefix) {
    return normalizedPrefix
        .split(' ')
        .map(escapeRegExp)
        .join('\\s+');
}

function stripLeadingPrefix(text, normalizedPrefix) {
    if (!normalizedPrefix) {
        return { matched: false, remainder: text };
    }

    const pattern = buildPrefixPattern(normalizedPrefix);
    const regex = new RegExp(`^\\s*${pattern}(?:\\s+|$)`, 'iu');
    const match = text.match(regex);

    if (!match) {
        return { matched: false, remainder: text };
    }

    return {
        matched: true,
        remainder: text.slice(match[0].length),
    };
}

function isSameAsParent(name, parentName) {
    const normalizedName = normalizeWhitespace(name).toLowerCase();
    const normalizedParent = normalizeWhitespace(parentName).toLowerCase();
    return Boolean(normalizedParent) && normalizedName === normalizedParent;
}

export function deduplicateCategoryPrefix(name, parentName) {
    const rawName = String(name ?? '');
    const normalizedParent = normalizeWhitespace(parentName);

    if (!rawName || !normalizedParent) {
        return rawName;
    }

    const normalizedName = rawName.normalize('NFC');
    const pattern = buildPrefixPattern(normalizedParent);
    const regex = new RegExp(`^\\s*(?:${pattern}\\s+)+${pattern}(?=\\s|$)`, 'iu');
    const match = normalizedName.match(regex);

    if (!match) {
        return rawName;
    }

    const remainder = normalizedName.slice(match[0].length);
    if (!remainder) {
        return normalizedParent;
    }

    const suffix = remainder.replace(/^\s+/, '');
    return suffix ? `${normalizedParent} ${suffix}` : `${normalizedParent} `;
}

export function suggestCategoryName(currentName, previousParent, nextParent) {
    const rawName = String(currentName ?? '');
    const prev = normalizeWhitespace(previousParent);
    const next = normalizeWhitespace(nextParent);

    if (!prev && !next) {
        return rawName;
    }

    let working = rawName.normalize('NFC');
    if (prev) {
        working = deduplicateCategoryPrefix(working, prev);
    }
    if (next) {
        working = deduplicateCategoryPrefix(working, next);
    }

    const candidates = [prev, next]
        .filter(Boolean)
        .sort((a, b) => b.length - a.length);

    let suffix = working.trim();
    for (const candidate of candidates) {
        const stripped = stripLeadingPrefix(suffix, candidate);
        if (stripped.matched) {
            suffix = stripped.remainder.trim();
            break;
        }
    }

    if (next) {
        const strippedNext = stripLeadingPrefix(suffix, next);
        if (strippedNext.matched) {
            suffix = strippedNext.remainder.trim();
        }
        return suffix ? `${next} ${suffix}` : `${next} `;
    }

    return suffix;
}

export function initCategoryName(form) {
    if (!form || form.dataset.categoryNameInitialized === 'true') {
        return;
    }

    const parentSelect = form.querySelector('select[name="parent_id"]');
    const nameInput = form.querySelector('input[name="name"]');
    if (!parentSelect || !nameInput) {
        return;
    }

    form.dataset.categoryNameInitialized = 'true';

    function getSelectedParentName() {
        const selectedOption = parentSelect.options[parentSelect.selectedIndex];
        return normalizeWhitespace(selectedOption?.dataset?.categoryName ?? '');
    }

    function syncCustomValidity() {
        const message = isSameAsParent(nameInput.value, getSelectedParentName())
            ? DUPLICATE_NAME_MESSAGE
            : '';
        nameInput.setCustomValidity(message);
    }

    let previousParent = getSelectedParentName();
    let pendingCaretToEnd = false;

    syncCustomValidity();

    parentSelect.addEventListener('change', () => {
        const nextParent = getSelectedParentName();
        const suggested = suggestCategoryName(nameInput.value, previousParent, nextParent);
        nameInput.value = suggested;
        previousParent = nextParent;
        pendingCaretToEnd = Boolean(nextParent) && suggested === `${nextParent} `;
        syncCustomValidity();
    });

    nameInput.addEventListener('focus', () => {
        if (!pendingCaretToEnd) {
            return;
        }
        pendingCaretToEnd = false;
        const end = nameInput.value.length;
        if (typeof nameInput.setSelectionRange === 'function') {
            nameInput.setSelectionRange(end, end);
        }
    });

    nameInput.addEventListener('input', (event) => {
        pendingCaretToEnd = false;
        if (!event.isComposing) {
            const deduped = deduplicateCategoryPrefix(nameInput.value, getSelectedParentName());
            if (deduped !== nameInput.value) {
                const selectionStart = typeof nameInput.selectionStart === 'number'
                    ? nameInput.selectionStart
                    : deduped.length;
                const delta = nameInput.value.length - deduped.length;
                nameInput.value = deduped;
                if (typeof nameInput.setSelectionRange === 'function') {
                    const nextCaret = Math.max(0, Math.min(deduped.length, selectionStart - delta));
                    nameInput.setSelectionRange(nextCaret, nextCaret);
                }
            }
        }
        syncCustomValidity();
    });
}
