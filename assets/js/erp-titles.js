// Animated headings, same as Armor ERP: splits the text into letters (styles in assets/css/erp-theme.css).
// Without JS the heading stays plain text.
(function () {
    var isCompanyEnd = /^(private|pvt\.?|limited|ltd\.?)$/i;

    function animate(el, n) {
        var text = el.textContent.replace(/\s+/g, ' ').trim();
        // Only plain Latin text: Gujarati / Hindi letters must not be separated
        if (!text || el.children.length || /[\u0900-\u0DFF]/.test(text)) return n;

        var words = text.split(' ');
        var last = words.length - 1;
        var subtitle = el.classList.contains('workspace-subtitle');

        var full = document.createElement('span');
        full.className = 'visually-hidden';
        full.textContent = text;
        var show = document.createElement('span');
        show.setAttribute('aria-hidden', 'true');

        words.forEach(function (word, i) {
            var red = subtitle
                ? i === last
                : i === 0 || (last > 1 && i === last) || (i > 1 && isCompanyEnd.test(word));
            var box = document.createElement('span');
            box.className = 'et-word ' + (red ? 'et-red' : 'et-steel');
            Array.from(word).forEach(function (letter) {
                var ch = document.createElement('span');
                ch.className = 'et-ch';
                ch.textContent = letter;
                ch.style.animationDelay = (0.1 + n++ * 0.03).toFixed(2) + 's';
                box.appendChild(ch);
            });
            if (i) show.appendChild(document.createTextNode(' '));
            show.appendChild(box);
        });

        el.replaceChildren(full, show);
        if (!subtitle) el.classList.add('erp-title');
        return n;
    }

    // The sub title follows the company name, letter by letter
    var n = 0;
    document.querySelectorAll('.workspace-title, .workspace-subtitle').forEach(function (el) { n = animate(el, n); });
    // Page name on every other page
    document.querySelectorAll('.breadcrumb-body .breadcrumb-item.active, .setup-header-title').forEach(function (el) { animate(el, 0); });
})();
