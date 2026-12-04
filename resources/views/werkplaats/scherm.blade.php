<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Werkplaatsbord · Boels Industrial</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%23FF6600'/%3E%3Ctext x='32' y='46' font-family='Arial,Helvetica,sans-serif' font-size='40' font-weight='bold' fill='%23fff' text-anchor='middle'%3EB%3C/text%3E%3C/svg%3E">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    @include('werkplaats._stijl')
    <style>
        html, body { margin: 0; background: #000; }
        body { overflow: hidden; }
        .wb.tv { height: 100vh; display: flex; flex-direction: column; padding: 1.1em 1.4em .8em; }
        .wb-balk { display: flex; align-items: center; gap: 1em; margin-bottom: .9em; }
        .wb-logo { width: 2.4em; height: 2.4em; border-radius: .6em; background: #ff6600; color: #fff; font: 700 1.6em/2.4em Arial, Helvetica, sans-serif; text-align: center; font-size: 1em; display: flex; align-items: center; justify-content: center; }
        .wb-logo b { font-size: 1.5em; }
        .wb-balk h1 { font-size: 1.9em; font-weight: 700; letter-spacing: -.03em; margin: 0; line-height: 1; }
        .wb-balk .sub { color: var(--wb-tekst-2); font-size: .9em; margin-top: .2em; }
        .wb-klok { margin-left: auto; text-align: right; }
        .wb-klok .tijd { font-size: 2.2em; font-weight: 700; letter-spacing: -.03em; font-variant-numeric: tabular-nums; line-height: 1; }
        .wb-klok .dag { color: var(--wb-tekst-2); font-size: .85em; margin-top: .15em; }
        .wb-vol { border: 0; background: var(--wb-vulling); color: var(--wb-tekst); border-radius: 999px; width: 2.4em; height: 2.4em; font-size: 1em; cursor: pointer; transition: opacity .3s ease; }
        .wb-vol:hover { background: rgba(118,118,128,.4); }
        body.vol .wb-vol { opacity: 0; pointer-events: none; }
        #wbBord { flex: 1; min-height: 0; display: flex; flex-direction: column; }
        #wbBord .wb-grid { flex: 1; min-height: 0; }
        #wbBord .wb-grid > section, #wbBord .wb-grid > aside { height: 100%; min-height: 0; display: flex; flex-direction: column; }
        #wbBord .wb-contracten, #wbBord .wb-zij { flex: 1; min-height: 0; overflow: hidden; align-content: start; }
        .wb.tv .wb-grid { grid-template-columns: minmax(0, 3fr) minmax(0, 1fr); }
        .wb-fout { position: fixed; right: 1em; bottom: .8em; font-size: .8em; color: var(--wb-oranje); display: none; }
    </style>
</head>
<body>
<div class="wb tv">
    <header class="wb-balk">
        <div class="wb-logo" aria-hidden="true"><b>B</b></div>
        <div>
            <h1>Werkplaats</h1>
            <div class="sub">Wat moet er nagekeken worden · depot {{ $b['depot'] }} · komende {{ $b['horizon'] }} dagen</div>
        </div>
        <div class="wb-klok"><div class="tijd" id="wbTijd">{{ now()->format('H:i') }}</div><div class="dag">{{ now()->locale('nl')->isoFormat('dddd D MMMM') }}</div></div>
        <button class="wb-vol" id="wbVol" type="button" title="Volledig scherm" aria-label="Volledig scherm"><i class="bi bi-arrows-fullscreen"></i></button>
    </header>
    <div id="wbBord">@include('werkplaats._bord', ['tv' => true, 'magToewijzen' => false, 'monteurs' => []])</div>
    <div class="wb-fout" id="wbFout"><i class="bi bi-wifi-off"></i> verbinding kwijt, laatste stand wordt getoond</div>
</div>
<script>
(function () {
    var bord = document.getElementById('wbBord');
    var dataUrl = @json(route('werkplaats.scherm.data', $sleutel));
    var stil = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Klok
    function klok() { var d = new Date(); document.getElementById('wbTijd').textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }
    setInterval(klok, 15000);

    // Volledig scherm (een TV-browser vraagt hier één klik voor)
    document.getElementById('wbVol').addEventListener('click', function () {
        var el = document.documentElement;
        (el.requestFullscreen || el.webkitRequestFullscreen || function () {}).call(el);
    });
    document.addEventListener('fullscreenchange', function () { document.body.classList.toggle('vol', !!document.fullscreenElement); });

    // Lange lijsten rustig doorscrollen: 8 s stilstaan bovenaan, dan langzaam naar beneden, onderaan 8 s, terug
    function scroller(el) {
        if (!el) return;
        var pos = 0, wacht = 8000, richting = 1, laatst = performance.now();
        function stap(t) {
            if (!el.isConnected) return;   // na verversen vervangen: deze lus stopt
            var dt = t - laatst; laatst = t;
            var max = el.scrollHeight - el.clientHeight;
            if (max > 4 && !stil) {
                if (wacht > 0) { wacht -= dt; }
                else if (richting === 1) { pos = Math.min(max, pos + dt * 0.03); if (pos >= max) { wacht = 8000; richting = -1; } }
                else { pos = 0; wacht = 8000; richting = 1; }
                el.scrollTop = pos;
            }
            requestAnimationFrame(stap);
        }
        requestAnimationFrame(stap);
    }
    function scrollers() { scroller(document.getElementById('wbContracten')); scroller(bord.querySelector('.wb-zij')); }
    scrollers();

    // Elke 60 s verversen zonder te knipperen; bij een fout blijft de laatste stand staan
    setInterval(function () {
        fetch(dataUrl, { cache: 'no-store' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
            .then(function (html) { bord.innerHTML = html; scrollers(); document.getElementById('wbFout').style.display = 'none'; })
            .catch(function () { document.getElementById('wbFout').style.display = 'block'; });
    }, 60000);

    // Eens per 6 uur de hele pagina opnieuw laden (geheugen van TV-browsers)
    setTimeout(function () { location.reload(); }, 6 * 3600 * 1000);
})();
</script>
</body>
</html>
