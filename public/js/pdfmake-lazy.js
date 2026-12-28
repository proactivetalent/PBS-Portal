/*
 * Stand-in for pdfmake. DataTables only needs window.pdfMake to exist to show
 * its PDF button; the real library and fonts are fetched on the first export.
 */
(function (w, d) {
    'use strict';
    var BASE = 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/';
    var loading = null;

    function script(src) {
        return new Promise(function (ok, fail) {
            var s = d.createElement('script');
            s.src = src; s.onload = ok;
            s.onerror = function () { s.remove(); fail(new Error('Could not load ' + src)); };
            d.head.appendChild(s);
        });
    }

    function load() {
        if (!loading) {
            loading = script(BASE + 'pdfmake.min.js')
                .then(function () { return script(BASE + 'vfs_fonts.js'); })
                .catch(function (e) { loading = null; w.pdfMake = stub; throw e; });
        }
        return loading;
    }

    function later(doc, method) {
        return function () {
            var args = arguments;
            load().then(function () {
                var pdf = w.pdfMake.createPdf(doc);
                pdf[method].apply(pdf, args);
            }).catch(function (e) {
                if (w.console) { console.error(e); }
                if (w.Swal) { w.Swal.fire('PDF export', 'The PDF tool could not load. Check your connection and try again.', 'error'); }
            });
        };
    }

    var stub = {
        createPdf: function (doc) {
            return { download: later(doc, 'download'), open: later(doc, 'open'), print: later(doc, 'print') };
        }
    };
    if (!w.pdfMake) { w.pdfMake = stub; }
})(window, document);
