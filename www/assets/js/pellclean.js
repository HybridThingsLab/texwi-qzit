function cleanFactsheetHtml(html) {
    const clean = DOMPurify.sanitize(html, {
        ALLOWED_TAGS: [
            'p', 'br',
            'strong', 'b',
            'em', 'i',
            'u', 's',
            'h1', 'h2', 'h3',
            'ul', 'ol', 'li',
            'a'
        ],
        ALLOWED_ATTR: ['href', 'title']
    });
    const doc = new DOMParser().parseFromString(
        clean,
        'text/html'
    );
    // NORMALIZE B TO STRONG
    doc.querySelectorAll('b').forEach(el => {
        const strong = doc.createElement('strong');
        while (el.firstChild) {
            strong.appendChild(el.firstChild);
        }
        el.replaceWith(strong);
    });
    // NORMALIZE I TO EM
    doc.querySelectorAll('i').forEach(el => {
        const em = doc.createElement('em');
        while (el.firstChild) {
            em.appendChild(el.firstChild);
        }
        el.replaceWith(em);
    });
    // REMOVE EMPTY FORMATTING ELEMENTS
    doc.querySelectorAll('strong, em, u, s').forEach(el => {
        if (!el.textContent.trim() && !el.querySelector('a')) {
            el.remove();
        }
    });
    // CONVERT BR ELEMENTS INTO PARAGRAPH BOUNDARIES
    doc.querySelectorAll('p, h1, h2, h3').forEach(block => {
        let currentBlock = block;
        while (currentBlock.querySelector('br')) {
            const br = currentBlock.querySelector('br');
            const range = doc.createRange();
            range.selectNodeContents(currentBlock);
            range.setStartAfter(br);
            const remainder = range.extractContents();
            br.remove();
            const next = document.createElement('p');
            next.appendChild(remainder);
            currentBlock.after(next);
            currentBlock = next;
        }
    });
    // REMOVE EMPTY PARAGRAPH AND HEADINGS
    doc.querySelectorAll('p, h1, h2, h3').forEach(block => {
        if (!block.textContent.trim() &&
            !block.querySelector('a, img, ul, ol')) {
            block.remove();
        }
    });
    // REMOVE EMPTY LIST ITEMS PRESERVING NESTED LISTS
    doc.querySelectorAll('li').forEach(li => {
        const text = Array.from(li.childNodes)
            .filter(node => !(
                node.nodeType === Node.ELEMENT_NODE &&
                ['UL', 'OL'].includes(node.tagName)
            ))
            .map(node => node.textContent || '')
            .join('')
            .trim();
        const hasNestedList = li.querySelector(':scope > ul, :scope > ol');
        if (!text && !hasNestedList) {
            li.remove();
        }
    });
    // REMOVE EMPTY LISTS
    doc.querySelectorAll('ul, ol').forEach(list => {
        if (!list.querySelector('li')) {
            list.remove();
        }
    });
    // WRAP LOOSE TEXT AND INLINE ELEMENTS IN PARAGRAPHS
    function wrapLooseContent(container) {
        let paragraph = null;
        Array.from(container.childNodes).forEach(node => {
            const isBlock =
                node.nodeType === Node.ELEMENT_NODE &&
                ['P', 'H1', 'H2', 'H3', 'UL', 'OL'].includes(node.tagName);
            if (isBlock) {
                paragraph = null;
                return;
            }
            if (
                node.nodeType === Node.TEXT_NODE &&
                !node.textContent.trim()
            ) {
                node.remove();
                return;
            }
            if (!paragraph) {
                paragraph = doc.createElement('p');
                container.insertBefore(paragraph, node);
            }
            paragraph.appendChild(node);
        });
    }
    wrapLooseContent(doc.body);
    return doc.body.innerHTML.trim();
}

function installEnterHandler(editorElement) {
    editorElement.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing) {
            return;
        }
        const selection = window.getSelection();
        if (!selection || !selection.rangeCount) return;
        const range = selection.getRangeAt(0);
        if (!editorElement.contains(range.startContainer)) return;
        // FIND THE CURRENT EDITING BLOCK
        const startElement = range.startContainer.nodeType === Node.ELEMENT_NODE
            ? range.startContainer
            : range.startContainer.parentElement;
        const listItem = startElement.closest('li');
        // KEEP NATIVE BROWSER BEHAVIOUR INSIDE LIST
        if (listItem) return;
        const block = startElement.closest('p, h1, h2, h3');
        if (!block || !editorElement.contains(block)) return;
        // ONLY HANDLE PARAGRAPHS AND HEADINGS
        if (!['P', 'H1', 'H2', 'H3'].includes(block.tagName)) return;
        event.preventDefault();
        // IF SELECTION EXTENDS OUTSIDE THIS BLOCK DO NOT MANIPULATE IT
        const endElement = range.endContainer.nodeType === Node.ELEMENT_NODE
            ? range.endContainer
            : range.endContainer.parentElement;
        if (!block.contains(endElement)) return;
        // REMOVE SELECTED CONTENT FIRST
        range.deleteContents();
        range.collapse(true);
        // EXTRACT EVERYTHING FOLLOWING THE CURSOR
        const suffixRange = document.createRange();
        suffixRange.selectNodeContents(block);
        suffixRange.setStart(
            range.startContainer,
            range.startOffset
        );
        const suffix = suffixRange.extractContents();
        // DETERMINE WETHER THE CURSOR WAS AT THE END OF THE BLOCK
        const isAtEnd = !suffix.textContent.trim() &&
            !suffix.querySelector('img, a');
        // CREATE THE NEXT BLOCK
        const nextBlock = document.createElement(
            block.matches('h1, h2, h3') && isAtEnd
                ? 'p'
                : block.tagName.toLowerCase()
        );
        // MOVE THE EXTRACTED CONTENT INTO THE NEW BLOCK
        nextBlock.appendChild(suffix);
        // INSERT AN EDITING PLACEHOLDER IF THE BLOCK IS EMTPY
        // THIS 'br' IS ONLY AN EDITING PLACEHOLDER NOT SAVED MARKUP
        if (!nextBlock.hasChildNodes()) {
            nextBlock.appendChild(document.createElement('br'));
        }
        block.after(nextBlock);
        // KEEP THE ORIGINAL BLOCK EDITABLE IF IT BECAME EMPTY
        if (!block.hasChildNodes()) {
            block.appendChild(document.createElement('br'));
        }
        // POSITION CURSOR AT THE BEGINNING OF THE NEW BLOCK
        const newRange = document.createRange();
        newRange.selectNodeContents(nextBlock);
        newRange.collapse(true);
        selection.removeAllRanges();
        selection.addRange(newRange);
        // NOTIFY PELL THAT THE CONTENT HAS CHANGED
        editorElement.dispatchEvent(new Event('input', {
            bubbles: true
        }));
    });
}
