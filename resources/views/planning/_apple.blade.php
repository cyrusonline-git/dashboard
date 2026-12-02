{{-- Planning in Apple-stijl (Wim 02-12-2026). Alleen voor planning/index en planning/show: alles valt onder .pl --}}
@push('head')
<style>
    .pl {
        --pl-tekst: #1d1d1f; --pl-tekst-2: #6e6e73; --pl-tekst-3: #8e8e93;
        --pl-vlak: #fff; --pl-vulling: rgba(120,120,128,.12); --pl-lijn: rgba(60,60,67,.14);
        --pl-groen: #248a3d; --pl-oranje: #c93400; --pl-rood: #d70015; --pl-blauw: #0071e3; --pl-paars: #8944ab; --pl-teal: #0a7f7a;
        --pl-ease: cubic-bezier(.32,.72,0,1);
        font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", system-ui, sans-serif;
        color: var(--pl-tekst); letter-spacing: -.005em; font-size: .9375rem;
    }
    body:has(.pl) { background: #f5f5f7; }
    body:has(.pl) .kop { background: rgba(255,255,255,.72); -webkit-backdrop-filter: saturate(180%) blur(20px); backdrop-filter: saturate(180%) blur(20px); border-bottom-color: transparent; box-shadow: 0 1px 0 var(--pl-lijn); }

    /* Koppen */
    .pl-titel { font-size: clamp(1.9rem, 3.2vw, 2.4rem); font-weight: 700; letter-spacing: -.028em; line-height: 1.08; margin: .25rem 0 .3rem; }
    .pl-sub { color: var(--pl-tekst-2); font-size: 1rem; line-height: 1.4; max-width: 52rem; margin: 0; }
    .pl-boven { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; }

    /* Gesegmenteerde keuze */
    .pl-segment { display: inline-flex; background: var(--pl-vulling); border-radius: 9px; padding: 2px; }
    .pl-segment a { padding: .32rem .95rem; border-radius: 7px; color: var(--pl-tekst); font-size: .8125rem; font-weight: 500; text-decoration: none; white-space: nowrap; transition: background-color .2s ease, box-shadow .2s ease, transform .1s ease-out; }
    .pl-segment a:hover { color: var(--pl-tekst); }
    .pl-segment a:active { transform: scale(.97); }
    .pl-segment a.actief { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.12), 0 0 0 .5px rgba(0,0,0,.04); font-weight: 600; }

    /* Banners */
    .pl-banner { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; background: var(--pl-vlak); border-radius: 14px; padding: .8rem 1rem; margin-bottom: .75rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .pl-banner > i { font-size: 1.15rem; }
    .pl-banner.rood > i { color: var(--pl-rood); } .pl-banner.oranje > i { color: var(--pl-oranje); }
    .pl-banner .tekst { flex: 1 1 24rem; line-height: 1.4; }
    .pl-banner .tekst strong { font-weight: 600; }

    /* Knoppen */
    .pl-knop { display: inline-flex; align-items: center; gap: .4rem; border: 0; border-radius: 999px; padding: .42rem 1rem; font-size: .8125rem; font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; transition: transform .1s ease-out, background-color .15s ease; }
    .pl-knop:active { transform: scale(.97); }
    .pl-knop.oranje { background: #ff6600; color: #fff; } .pl-knop.oranje:hover { background: #e65c00; color: #fff; }
    .pl-knop.zacht { background: var(--pl-vulling); color: var(--pl-tekst); } .pl-knop.zacht:hover { background: rgba(120,120,128,.2); color: var(--pl-tekst); }
    .pl-knop.rood { background: rgba(215,0,21,.1); color: var(--pl-rood); } .pl-knop.rood:hover { background: rgba(215,0,21,.16); color: var(--pl-rood); }
    .pl-knop.geel { background: rgba(201,52,0,.1); color: var(--pl-oranje); } .pl-knop.geel:hover { background: rgba(201,52,0,.16); color: var(--pl-oranje); }

    /* Werkbalk: doorschijnend, blijft onder de kopbalk staan */
    .pl-werkbalk { position: sticky; top: 56px; z-index: 15; margin: 0 -.5rem 1rem; padding: .6rem .5rem; background: rgba(245,245,247,.78); -webkit-backdrop-filter: saturate(180%) blur(20px); backdrop-filter: saturate(180%) blur(20px); transition: box-shadow .25s ease; }
    .pl-werkbalk.los { box-shadow: 0 1px 0 var(--pl-lijn); }
    .pl-werkbalk-in { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
    .pl-zoek { position: relative; flex: 0 1 17rem; }
    .pl-zoek i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); color: var(--pl-tekst-3); font-size: .85rem; }
    .pl-zoek input { width: 100%; border: 0; border-radius: 10px; background: var(--pl-vulling); padding: .45rem .8rem .45rem 2rem; font-size: .875rem; outline: 0; transition: background-color .15s ease, box-shadow .15s ease; }
    .pl-zoek input:focus { background: #fff; box-shadow: 0 0 0 3px rgba(255,102,0,.25); }
    .pl-kies { border: 0; border-radius: 10px; background: var(--pl-vulling); padding: .45rem 1.9rem .45rem .8rem; font-size: .8125rem; font-weight: 500; appearance: none; -webkit-appearance: none; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M4 6l4 4 4-4' fill='none' stroke='%236e6e73' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .55rem center; background-size: .8rem; max-width: 13rem; }
    .pl-kies:focus { outline: 0; box-shadow: 0 0 0 3px rgba(255,102,0,.25); }
    .pl-chip { position: relative; display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .38rem .8rem; font-size: .8125rem; font-weight: 500; background: transparent; box-shadow: inset 0 0 0 1px rgba(60,60,67,.2); cursor: pointer; user-select: none; transition: background-color .15s ease, color .15s ease, box-shadow .15s ease, transform .1s ease-out; }
    .pl-chip:active { transform: scale(.97); }
    .pl-chip input { position: absolute; opacity: 0; pointer-events: none; }
    .pl-chip:has(input:checked) { background: #1d1d1f; color: #fff; box-shadow: none; }
    .pl-chip:has(input:focus-visible) { box-shadow: 0 0 0 3px rgba(255,102,0,.35); }
    .pl-telling { margin-left: auto; font-size: .8125rem; color: var(--pl-tekst-2); font-variant-numeric: tabular-nums; white-space: nowrap; }
    .pl-telling strong { color: var(--pl-tekst); font-weight: 600; }

    /* Dagen: kop blijft staan tijdens het scrollen (zoals sectiekoppen op iOS) */
    .pl-dag { margin-bottom: 1.5rem; }
    .pl-dagkop { position: sticky; top: calc(56px + var(--pl-werkh, 56px) - 1rem); z-index: 10; display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .55rem .25rem .45rem; background: rgba(245,245,247,.86); -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px); }
    .pl-dagkop h2 { font-size: 1.25rem; font-weight: 700; letter-spacing: -.02em; margin: 0; }
    .pl-dagkop h2 .datum { font-weight: 500; color: var(--pl-tekst-2); font-size: 1rem; letter-spacing: -.01em; margin-left: .35rem; }
    .pl-dagkop .info { font-size: .8125rem; color: var(--pl-tekst-2); font-variant-numeric: tabular-nums; white-space: nowrap; }
    .pl-dagkop .label { display: inline-block; font-size: .72rem; font-weight: 600; padding: .12rem .5rem; border-radius: 999px; vertical-align: .2em; margin-left: .4rem; }
    .pl-dagkop .label.vandaag { background: #ff6600; color: #fff; } .pl-dagkop .label.laat { background: rgba(215,0,21,.12); color: var(--pl-rood); }
    .pl-groep { background: var(--pl-vlak); border-radius: 14px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.04); }

    /* Orderrij */
    .pl-rij { position: relative; display: grid; grid-template-columns: 4px minmax(14rem, 2fr) minmax(8rem, 1fr) minmax(9rem, 1.1fr) minmax(7rem, .9fr) minmax(7rem, 1fr) auto; gap: 1rem; align-items: center; padding: .8rem 1rem .8rem 0; color: inherit; text-decoration: none; transition: background-color .15s ease; }
    .pl-rij + .pl-rij::before { content: ""; position: absolute; top: 0; left: 1.25rem; right: 0; height: 1px; background: var(--pl-lijn); transform: scaleY(.5); transform-origin: top; }
    .pl-rij:hover { background: #fafafa; color: inherit; }
    .pl-rij:active { background: #f0f0f2; }
    .pl-rij .streep { align-self: stretch; border-radius: 0 3px 3px 0; background: transparent; }
    .pl-rij.st-volledig .streep, .pl-rij.st-geleverd .streep { background: #34c759; }
    .pl-rij.st-deels .streep { background: #ff9f0a; }
    .pl-rij.st-te-laat .streep { background: #ff3b30; }
    .pl-rij.st-offerte .streep { background: #af52de; }
    .pl-rij.st-niet-op-scanner .streep { background: #ff3b30; }
    .pl-rij.st-geen-ref .streep { background: #ffcc00; }
    .pl-klant { font-weight: 600; letter-spacing: -.01em; line-height: 1.3; }
    .pl-klein { font-size: .8125rem; color: var(--pl-tekst-2); line-height: 1.35; }
    .pl-min { min-width: 0; }
    .pl-afkap { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pl-soort { display: inline-block; font-size: .72rem; font-weight: 600; padding: .14rem .55rem; border-radius: 999px; white-space: nowrap; }
    .pl-soort.huur { background: rgba(255,102,0,.12); color: #c44f00; }
    .pl-soort.verkoop { background: rgba(0,113,227,.1); color: var(--pl-blauw); }
    .pl-soort.transfer_in, .pl-soort.transfer_uit { background: rgba(10,127,122,.12); color: var(--pl-teal); }
    .pl-soort.retour { background: rgba(215,0,21,.1); color: var(--pl-rood); }
    .pl-soort.offerte { background: rgba(137,68,171,.12); color: var(--pl-paars); }
    .pl-soort.overig { background: var(--pl-vulling); color: var(--pl-tekst-2); }
    .pl-let { display: inline-flex; align-items: center; gap: .25rem; font-size: .72rem; font-weight: 600; padding: .12rem .5rem; border-radius: 999px; margin-top: .25rem; white-space: nowrap; }
    .pl-let.rood { background: rgba(215,0,21,.1); color: var(--pl-rood); }
    .pl-let.geel { background: rgba(255,204,0,.22); color: #8a6100; }
    .pl-let.teal { background: rgba(10,127,122,.12); color: var(--pl-teal); }
    .pl-bijhuur { font-size: .75rem; color: var(--pl-tekst-2); margin-top: .25rem; line-height: 1.35; }

    /* Pickstand als voortgangsbalk */
    .pl-pick { font-size: .8125rem; font-variant-numeric: tabular-nums; }
    .pl-pick .balk { height: 6px; border-radius: 3px; background: var(--pl-vulling); overflow: hidden; margin-top: .3rem; max-width: 9rem; }
    .pl-pick .balk span { display: block; height: 100%; border-radius: 3px; background: #ff9f0a; transform-origin: left; }
    .pl-pick.volledig .balk span { background: #34c759; }
    .pl-pick.niets .balk span { background: transparent; }
    .pl-pick .waarde { font-weight: 600; }
    .pl-pick.volledig .waarde { color: var(--pl-groen); }
    .pl-pick .rust { color: var(--pl-tekst-3); }
    .pl-nr { text-align: right; white-space: nowrap; }
    .pl-nr .nummer { font-variant-numeric: tabular-nums; font-weight: 500; font-size: .875rem; }
    .pl-nr .wanneer { font-size: .75rem; color: var(--pl-tekst-3); }
    .pl-nr .wanneer.laat { color: var(--pl-rood); font-weight: 600; }
    .pl-pijl { color: #c7c7cc; padding-right: .25rem; }
    .pl-vlag { color: var(--pl-rood); margin-left: .3rem; }

    .pl .stand-balk { border: 0; background: transparent; padding: 0 .25rem; margin-bottom: .9rem; color: var(--pl-tekst-3); }

    /* Uitgeklapt blok "vandaag al uitgeleverd" */
    .pl-uitklap { background: var(--pl-vlak); border-radius: 14px; margin-bottom: 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); overflow: hidden; }
    .pl-uitklap summary { list-style: none; display: flex; align-items: center; gap: .6rem; padding: .8rem 1rem; cursor: pointer; }
    .pl-uitklap summary::-webkit-details-marker { display: none; }
    .pl-uitklap summary .pijl { margin-left: auto; color: #c7c7cc; transition: transform .35s var(--pl-ease); }
    .pl-uitklap[open] summary .pijl { transform: rotate(90deg); }
    .pl-uitklap summary:active { background: #f5f5f7; }
    .pl-uitklap .pl-groep { border-radius: 0; box-shadow: none; border-top: 1px solid var(--pl-lijn); }

    .pl-leeg { background: var(--pl-vlak); border-radius: 14px; padding: 2.5rem 1rem; text-align: center; color: var(--pl-tekst-2); }
    .pl-sectie-titel { font-size: 1.5rem; font-weight: 700; letter-spacing: -.024em; margin: 2.5rem 0 .2rem; }

    /* Orderdetail */
    .pl-terug { display: inline-flex; align-items: center; gap: .25rem; font-size: .9375rem; color: #ff6600; text-decoration: none; margin-bottom: .5rem; }
    .pl-terug:hover { color: #e65c00; }
    .pl-feiten { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; margin-top: .5rem; color: var(--pl-tekst-2); }
    .pl-feiten strong { color: var(--pl-tekst); font-weight: 600; }
    .pl-kop-sectie { font-size: .8125rem; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; color: var(--pl-tekst-2); margin: 0 1rem .45rem; }
    .pl-lijst { background: var(--pl-vlak); border-radius: 14px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.04); margin-bottom: 1.5rem; }
    .pl-lijst .regel { position: relative; display: flex; gap: 1rem; padding: .7rem 1rem; align-items: baseline; }
    .pl-lijst .regel + .regel::before { content: ""; position: absolute; top: 0; left: 1rem; right: 0; height: 1px; background: var(--pl-lijn); transform: scaleY(.5); transform-origin: top; }
    .pl-lijst .regel .lbl { flex: 0 0 8.5rem; color: var(--pl-tekst-2); font-size: .875rem; }
    .pl-lijst .regel .val { flex: 1; min-width: 0; font-size: .9rem; overflow-wrap: anywhere; }
    .pl-lijst .regel .val .bijzin { color: var(--pl-tekst-3); font-size: .8125rem; }
    .pl-veld { width: 100%; border: 0; border-radius: 10px; background: var(--pl-vulling); padding: .55rem .75rem; outline: 0; font-size: .9rem; resize: vertical; }
    .pl-veld:focus { background: #fff; box-shadow: 0 0 0 3px rgba(255,102,0,.25); }
    .pl-schakel { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem 1rem; cursor: pointer; }
    .pl-schakel input { appearance: none; -webkit-appearance: none; width: 2.6rem; height: 1.55rem; border-radius: 999px; background: rgba(120,120,128,.24); position: relative; cursor: pointer; transition: background-color .25s ease; flex: none; margin: 0; }
    .pl-schakel input::after { content: ""; position: absolute; top: 2px; left: 2px; width: calc(1.55rem - 4px); height: calc(1.55rem - 4px); border-radius: 50%; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,.2); transition: transform .3s var(--pl-ease); }
    .pl-schakel input:checked { background: #ff3b30; }
    .pl-schakel input:checked::after { transform: translateX(1.05rem); }
    .pl-schakel input:focus-visible { box-shadow: 0 0 0 3px rgba(255,102,0,.35); }
    .pl-tabel { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .pl-tabel th { text-align: left; font-size: .72rem; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; color: var(--pl-tekst-2); padding: .65rem .75rem .45rem; white-space: nowrap; }
    .pl-tabel td { padding: .6rem .75rem; border-top: 1px solid var(--pl-lijn); vertical-align: middle; }
    .pl-tabel td.r, .pl-tabel th.r { text-align: right; font-variant-numeric: tabular-nums; }
    .pl-tabel tr.nieuw td { background: rgba(255,204,0,.12); }
    .pl-tabel code { background: transparent; padding: 0; color: var(--pl-tekst-2); font-size: .8125rem; }

    .pl a:focus-visible, .pl button:focus-visible { outline: 3px solid rgba(255,102,0,.4); outline-offset: 2px; }

    @media (max-width: 1100px) {
        .pl-rij { grid-template-columns: 4px minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1fr) auto; }
        .pl-rij .kol-verkoper, .pl-rij .kol-ref { display: none; }
    }
    @media (max-width: 680px) {
        .pl-rij { grid-template-columns: 4px minmax(0, 1fr) auto; row-gap: .4rem; }
        .pl-rij .kol-soort, .pl-rij .kol-pick { grid-column: 2; }
        .pl-dagkop, .pl-werkbalk { position: static; }
        .pl-lijst .regel { flex-direction: column; gap: .15rem; }
        .pl-lijst .regel .lbl { flex: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pl *, .pl *::before, .pl *::after { transition-duration: .01ms !important; animation: none !important; }
        .pl .pl-knop:active, .pl .pl-chip:active, .pl .pl-segment a:active { transform: none; }
    }
    @media (prefers-reduced-transparency: reduce) {
        .pl-werkbalk, .pl-dagkop, body:has(.pl) .kop { background: #f5f5f7; -webkit-backdrop-filter: none; backdrop-filter: none; }
    }
    @media (prefers-contrast: more) {
        .pl { --pl-lijn: rgba(0,0,0,.45); --pl-tekst-2: #3a3a3c; --pl-tekst-3: #48484a; }
        .pl-groep, .pl-lijst, .pl-banner, .pl-uitklap { box-shadow: 0 0 0 1px rgba(0,0,0,.5); }
    }
</style>
@endpush
