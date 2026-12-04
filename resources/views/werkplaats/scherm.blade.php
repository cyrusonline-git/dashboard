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
        .wb-logo-img { height: 3.4em; width: auto; display: block; border-radius: .35em; }
        .wb-balk h1 { font-size: 1.9em; font-weight: 700; letter-spacing: -.03em; margin: 0; line-height: 1; }
        .wb-balk .sub { color: var(--wb-tekst-2); font-size: .9em; margin-top: .2em; }
        .wb-klok { margin-left: auto; text-align: right; }
        .wb-klok .tijd { font-size: 2.2em; font-weight: 700; letter-spacing: -.03em; font-variant-numeric: tabular-nums; line-height: 1; }
        .wb-klok .dag { color: var(--wb-tekst-2); font-size: .85em; margin-top: .15em; }
        .wb-vol { border: 0; background: var(--wb-vulling); color: var(--wb-tekst); border-radius: 999px; width: 2.4em; height: 2.4em; font-size: 1em; cursor: pointer; transition: opacity .3s ease; }
        .wb-vol:hover { background: rgba(118,118,128,.4); }
        body.vol .wb-vol { opacity: 0; pointer-events: none; }
        #wbBord { flex: 1; min-height: 0; display: flex; flex-direction: column; }
        #wbBord > section { flex: 1; min-height: 0; display: flex; flex-direction: column; }
        #wbBord .wb-lijst { flex: 1; min-height: 0; overflow: hidden; }
        #wbBord .wb-lijstkop { position: sticky; top: 0; z-index: 2; background: var(--wb-vlak); }
        .wb-blad { position: fixed; left: 1.4em; bottom: .7em; font-size: .8em; color: var(--wb-tekst-2); font-variant-numeric: tabular-nums; }
        .wb-fout { position: fixed; right: 1em; bottom: .8em; font-size: .8em; color: var(--wb-oranje); display: none; }
    </style>
</head>
<body>
<div class="wb tv">
    <header class="wb-balk">
        <img class="wb-logo-img" src="{{ asset('images/boels-industrial.png') }}" alt="Boels Industrial">
        <div>
            <h1>Werkplaats</h1>
            <div class="sub">Wat moet er nagekeken worden · depot {{ $b['depot'] }} · komende {{ $b['horizon'] }} dagen</div>
        </div>
        <div class="wb-klok"><div class="tijd" id="wbTijd">{{ now()->format('H:i') }}</div><div class="dag">{{ now()->locale('nl')->isoFormat('dddd D MMMM') }}</div></div>
        <button class="wb-vol" id="wbVol" type="button" title="Volledig scherm" aria-label="Volledig scherm"><i class="bi bi-arrows-fullscreen"></i></button>
    </header>
    <div id="wbBord">@include('werkplaats._bord', ['tv' => true, 'magToewijzen' => false, 'monteurs' => []])</div>
    <div class="wb-blad" id="wbBlad" aria-live="polite"></div>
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

    // Lange lijsten per bladzijde tonen (Wim 04-12-2026): elke 12 s één scherm verder, aan het eind terug naar boven.
    // Met setInterval i.p.v. een animatielus: werkt ook als Windows/TV "animaties" heeft uitgezet.
    var blad = 0, bladTimer = null;
    function bladzijden() {
        var el = document.getElementById('wbContracten');
        var ind = document.getElementById('wbBlad');
        if (!el) { if (ind) ind.textContent = ''; return; }
        var kop = el.querySelector('.wb-lijstkop');
        var stap = Math.max(100, el.clientHeight - (kop ? kop.offsetHeight : 0) - 8);
        var max = el.scrollHeight - el.clientHeight;
        var aantal = max > 4 ? Math.ceil(max / stap) + 1 : 1;
        if (blad >= aantal) blad = 0;
        el.scrollTo({ top: Math.min(max, blad * stap), behavior: stil ? 'auto' : 'smooth' });
        if (ind) ind.textContent = aantal > 1 ? 'blad ' + (blad + 1) + ' van ' + aantal : '';
    }
    function scrollers() {
        blad = 0;
        bladzijden();
        if (bladTimer) clearInterval(bladTimer);
        bladTimer = setInterval(function () { blad++; bladzijden(); }, 12000);
    }
    scrollers();
    window.addEventListener('resize', bladzijden);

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
