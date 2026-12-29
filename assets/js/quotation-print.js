// Splits the quotation over A4 sheets. Every sheet repeats the letterhead, title, customer and column
// headings; the totals, bank details, terms and signature are on the last one.
(function () {
    var doc = document.getElementById('quotationDoc');
    var master = doc.querySelector('.q-sheet').cloneNode(true);

    function newSheet(last) {
        var sheet = master.cloneNode(true);
        sheet.querySelectorAll('.q-row').forEach(function (r) { r.remove(); });
        if (!last) {
            sheet.querySelectorAll('.q-end').forEach(function (e) { e.remove(); });
            var cols = sheet.querySelectorAll('.q-items th').length;
            sheet.querySelector('.q-items tfoot').innerHTML = '<tr><td class="r" colspan="' + cols + '">Continued on next page...</td></tr>';
        }
        doc.appendChild(sheet);
        return sheet;
    }

    function fits(sheet) {
        var area = sheet.querySelector('.q-items');
        area.classList.add('q-measure');
        var ok = area.querySelector('table').offsetHeight <= area.clientHeight;
        area.classList.remove('q-measure');
        return ok;
    }

    // Adds rows until the sheet is full; returns how many were placed
    function fill(sheet, rows) {
        var end = sheet.querySelector('.q-fill'), n = 0;
        for (; n < rows.length; n++) {
            var row = rows[n].cloneNode(true);
            end.before(row);
            if (!fits(sheet) && n > 0) { row.remove(); break; }
        }
        return n;
    }

    function build() {
        doc.innerHTML = '';
        doc.classList.remove('q-compact');
        var rows = Array.from(master.querySelectorAll('.q-row')), sheet, placed;

        // A little too long for one page: use the smaller text if that saves the second page
        sheet = newSheet(true);
        if (fill(sheet, rows) < rows.length) {
            doc.classList.add('q-compact');
            sheet.remove();
            sheet = newSheet(true);
            if (fill(sheet, rows) < rows.length) doc.classList.remove('q-compact');
        }
        sheet.remove();

        for (;;) {
            sheet = newSheet(true);
            placed = fill(sheet, rows);
            if (placed === rows.length) break;
            sheet.remove();
            sheet = newSheet(false);
            // Always leave one item for the last sheet, next to the totals
            placed = fill(sheet, rows.slice(0, -1));
            rows = rows.slice(placed);
        }

        // Very long terms or remarks: move them to a sheet of their own
        if (!fits(sheet)) {
            var extra = newSheet(true);
            extra.querySelectorAll('.q-items, .q-split, .q-words, .q-sign').forEach(function (e) { e.remove(); });
            sheet.querySelector('.q-notes').remove();
        }

        var sheets = doc.querySelectorAll('.q-sheet');
        if (sheets.length > 1) {
            sheets.forEach(function (s, i) {
                s.querySelector('.q-page-no').textContent = 'Page ' + (i + 1) + ' of ' + sheets.length;
            });
        }
    }

    var btn = document.getElementById('toggleLetterheadBtn');
    if (btn) {
        btn.addEventListener('click', function () {
            var plain = doc.classList.toggle('q-plain');
            document.getElementById('toggleLetterheadTxt').textContent = plain ? 'Show Letterhead' : 'Hide Letterhead';
            build();
        });
    }

    build();
    // The plain header's logo changes the free height once it has loaded
    window.addEventListener('load', build);
    // Text widths change once the font is in
    document.fonts.ready.then(build);
})();
