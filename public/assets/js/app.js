(function () {
    var form = document.getElementById('doc-form');
    if (!form) return;
    var body = form.querySelector('#lines tbody');
    var fmt = function (n) {
        return n.toLocaleString('fr-BE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
    };

    function recalc() {
        var subtotal = 0, lineNets = [];
        body.querySelectorAll('tr.line').forEach(function (tr) {
            var q = parseFloat(tr.querySelector('.qty').value) || 0;
            var p = parseFloat(tr.querySelector('.pu').value) || 0;
            var base = Math.round(q * p * 100) / 100;
            var rate = Math.min(100, Math.max(0, parseFloat(tr.querySelector('.discount-rate').value) || 0));
            var net = tr.querySelector('.discount-source').value === 'net'
                ? Math.min(base, Math.max(0, parseFloat(tr.querySelector('.discount-net').value) || 0))
                : Math.round(base * (1 - rate / 100) * 100) / 100;
            var discount = Math.round((base - net) * 100) / 100;
            if (document.activeElement !== tr.querySelector('.discount-net')) tr.querySelector('.discount-net').value = net.toFixed(2);
            if (document.activeElement !== tr.querySelector('.discount-rate')) tr.querySelector('.discount-rate').value = (base ? discount / base * 100 : 0).toFixed(2);
            tr.querySelector('.line-total').textContent = fmt(net);
            subtotal += net;
            lineNets.push(net);
        });
        subtotal = Math.round(subtotal * 100) / 100;
        var dr = Math.min(100, Math.max(0, parseFloat(document.querySelector('.document-discount-rate').value) || 0));
        var netHt = document.querySelector('.document-discount-source').value === 'net'
            ? Math.min(subtotal, Math.max(0, parseFloat(document.querySelector('.document-discount-net').value) || 0))
            : Math.round(subtotal * (1 - dr / 100) * 100) / 100;
        var documentDiscount = Math.round((subtotal - netHt) * 100) / 100;
        if (document.activeElement !== document.querySelector('.document-discount-net')) document.querySelector('.document-discount-net').value = netHt.toFixed(2);
        if (document.activeElement !== document.querySelector('.document-discount-rate')) document.querySelector('.document-discount-rate').value = (subtotal ? documentDiscount / subtotal * 100 : 0).toFixed(2);
        var tva = 0;
        body.querySelectorAll('tr.line').forEach(function (tr, index) {
            var lineNet = lineNets[index] || 0;
            var share = subtotal ? lineNet / subtotal : 0;
            var adjustedNet = Math.round((lineNet - documentDiscount * share) * 100) / 100;
            tva += Math.round(adjustedNet * (parseFloat(tr.querySelector('.tva').value) || 0)) / 100;
        });
        tva = Math.round(tva * 100) / 100;
        document.getElementById('t-subtotal').textContent = fmt(subtotal);
        document.getElementById('t-discount').textContent = fmt(documentDiscount);
        document.getElementById('t-ht').textContent = fmt(netHt);
        document.getElementById('t-tva').textContent = fmt(tva);
        document.getElementById('t-ttc').textContent = fmt(netHt + tva);
    }

    function reindex() {
        body.querySelectorAll('tr.line').forEach(function (tr, i) {
            tr.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(/lines\[\d+\]/, 'lines[' + i + ']');
            });
        });
    }

    form.addEventListener('input', function (e) {
        if (e.target.classList.contains('discount-rate')) e.target.closest('tr').querySelector('.discount-source').value = 'rate';
        if (e.target.classList.contains('discount-net')) e.target.closest('tr').querySelector('.discount-source').value = 'net';
        if (e.target.classList.contains('document-discount-rate')) document.querySelector('.document-discount-source').value = 'rate';
        if (e.target.classList.contains('document-discount-net')) document.querySelector('.document-discount-source').value = 'net';
        recalc();
    });
    form.addEventListener('change', function (e) {
        if (!e.target.classList.contains('prod')) return;
        var p = (window.MPE_PRODUCTS || []).find(function (x) { return x.id == e.target.value; });
        if (!p) return;
        var tr = e.target.closest('tr');
        tr.querySelector('.desc').value = p.description;
        tr.querySelector('.pu').value = p.prix;
        tr.querySelector('.tva').value = p.tva;
        recalc();
    });
    form.addEventListener('click', function (e) {
        var rm = e.target.closest('.rm-line');
        if (rm && body.querySelectorAll('tr.line').length > 1) {
            rm.closest('tr').remove();
            reindex();
            recalc();
        }
    });
    document.getElementById('add-line').addEventListener('click', function () {
        var last = body.querySelector('tr.line:last-child');
        var tr = last.cloneNode(true);
        tr.querySelectorAll('input, textarea').forEach(function (el) {
            el.value = el.classList.contains('qty') ? 1 : (el.classList.contains('tva') ? last.querySelector('.tva').value : (el.classList.contains('discount-source') ? 'rate' : ''));
        });
        tr.querySelector('select').value = '';
        body.appendChild(tr);
        reindex();
        recalc();
    });
    recalc();
})();
