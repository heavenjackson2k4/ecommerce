import assert from 'node:assert/strict';
import test from 'node:test';
import { suggestCategoryName, deduplicateCategoryPrefix } from '../../resources/js/category-name.js';

const suggestions = [
    ['starts an empty name with the selected parent', '', '', 'Giày', 'Giày '],
    ['prefixes a manually entered suffix', 'Adidas', '', 'Giày bóng chuyền', 'Giày bóng chuyền Adidas'],
    ['keeps the suffix when selecting a more specific parent', 'Giày Adidas', 'Giày', 'Giày bóng chuyền', 'Giày bóng chuyền Adidas'],
    ['keeps the suffix when changing sibling parents', 'Giày bóng chuyền Adidas', 'Giày bóng chuyền', 'Giày đá bóng', 'Giày đá bóng Adidas'],
    ['replaces the full old prefix when selecting a broader parent', 'Giày bóng chuyền Adidas', 'Giày bóng chuyền', 'Giày', 'Giày Adidas'],
    ['does not duplicate an already typed more specific prefix', 'Giày bóng chuyền Adidas', 'Giày', 'Giày bóng chuyền', 'Giày bóng chuyền Adidas'],
    ['accepts an existing full name on the first selection', 'Giày bóng chuyền Adidas', '', 'Giày bóng chuyền', 'Giày bóng chuyền Adidas'],
    ['preserves the suffix when clearing the parent', 'Giày Adidas', 'Giày', '', 'Adidas'],
    ['replaces a prefix without a suffix', 'Giày', 'Giày', 'Giày bóng chuyền', 'Giày bóng chuyền '],
    ['does not strip a prefix inside another word', 'GiàyAnh', 'Giày', 'Áo', 'Áo GiàyAnh'],
    ['preserves parent words inside the suffix', 'Giày Adidas giày nhẹ', 'Giày', 'Áo', 'Áo Adidas giày nhẹ'],
    ['preserves Unicode and slashes in the suffix', 'Giày Mizuno α/β', 'Giày', 'Giày cầu lông', 'Giày cầu lông Mizuno α/β'],
];
for (const [description,current,previous,next,expected] of suggestions) {
    test(description, () => assert.equal(suggestCategoryName(current,previous,next),expected));
}

test('removes only repeated leading parent names after pasting a full name', () => {
    assert.equal(deduplicateCategoryPrefix('Giày Giày bóng chuyền','Giày'),'Giày bóng chuyền');
    assert.equal(deduplicateCategoryPrefix('Giày Giày Giày bóng chuyền','Giày'),'Giày bóng chuyền');
    assert.equal(deduplicateCategoryPrefix('giày GIÀY bóng chuyền','Giày'),'Giày bóng chuyền');
    assert.equal(deduplicateCategoryPrefix('Giày dép','Giày'),'Giày dép');
});

test('treats punctuation in parent names literally', () => {
    assert.equal(deduplicateCategoryPrefix('Áo (nam) Áo (nam) Polo','Áo (nam)'),'Áo (nam) Polo');
});

test('recognizes equivalent Unicode accents when removing duplicate prefixes', () => {
    const decomposed = 'Giày Giày bóng chuyền'.normalize('NFD');
    assert.equal(deduplicateCategoryPrefix(decomposed,'Giày').normalize('NFC'),'Giày bóng chuyền');
});

test('does not truncate a typed suffix to fit the input length', () => {
    const suffix = 'A'.repeat(160);
    assert.equal(suggestCategoryName('Giày ' + suffix,'Giày','Áo'),'Áo ' + suffix);
});

test('keeps trailing spaces usable while typing and deduplicating pasted text', () => {
    assert.equal(deduplicateCategoryPrefix('Giày Adidas ','Giày'),'Giày Adidas ');
    assert.equal(deduplicateCategoryPrefix('Giày Giày bóng chuyền ','Giày'),'Giày bóng chuyền ');
});
