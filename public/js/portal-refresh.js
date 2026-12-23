/*
 * PBS Portal refresh: colour-coded status labels in DataTables.
 *
 * Presentation only. After a table draws, short plain-text cells in columns
 * whose heading mentions "status" are wrapped in a coloured label. The cell's
 * text is unchanged, and DataTables keeps its own copy of the data for search,
 * sorting, filter buttons and exports, so none of those are affected.
 * Remove the <script> line in portal/master.blade.php to turn it off.
 */
(function ($) {
    'use strict';
    if (!$ || !$.fn) { return; }

    var RULES = [
        {cls: 'pr-st-alert', re: /^(open|active|default|in default|uncorrected|refused|no access|expired|violation|failed|vacate|stop work)\b/i},
        {cls: 'pr-st-warn', re: /^(pending|in progress|assigned|started|docketed|scheduled|processing|referred|unassigned|draft|email sent|partial|hearing)\b/i},
        {cls: 'pr-st-ok', re: /^(closed|resolved|corrected|completed?|complied|signed off|current|dismissed|paid|issued|approved|work done|certified|cured)\b/i}
    ];

    function classFor(text) {
        for (var i = 0; i < RULES.length; i++) {
            if (RULES[i].re.test(text)) { return RULES[i].cls; }
        }
        return 'pr-st-neutral';
    }

    function statusColumns(table) {
        var cols = [];
        $(table).find('thead tr').last().children('th, td').each(function (idx) {
            if (/status|disposition/i.test($(this).text())) { cols.push(idx); }
        });
        return cols;
    }

    function decorate(table) {
        var cols = statusColumns(table);
        if (!cols.length) { return; }
        $(table).find('tbody tr').each(function () {
            var cells = this.children;
            for (var c = 0; c < cols.length; c++) {
                var td = cells[cols[c]];
                if (!td || td.getAttribute('data-pr-status') || td.children.length) { continue; }
                var text = (td.textContent || '').trim();
                if (!text || text.length > 32) { continue; }
                var span = document.createElement('span');
                span.className = 'pr-status ' + classFor(text);
                span.textContent = text;
                td.textContent = '';
                td.appendChild(span);
                td.setAttribute('data-pr-status', '1');
            }
        });
    }

    $(document).on('draw.dt', function (e, settings) {
        try { decorate(settings.nTable); } catch (err) { /* never break a page */ }
    });
})(window.jQuery);
