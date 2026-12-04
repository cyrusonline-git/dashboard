{{-- Werkplaatsbord in Apple-stijl (Wim 04-12-2026). Licht (in de app) en donker (.wb.tv, TV-scherm). Alles valt onder .wb --}}
<style>
    .wb {
        --wb-tekst: #1d1d1f; --wb-tekst-2: #6e6e73; --wb-tekst-3: #8e8e93;
        --wb-bg: #f5f5f7; --wb-vlak: #fff; --wb-vlak-2: #fafafa; --wb-lijn: rgba(60,60,67,.14); --wb-vulling: rgba(120,120,128,.12);
        --wb-groen: #248a3d; --wb-groen-bg: rgba(52,199,89,.14); --wb-oranje: #c93400; --wb-oranje-bg: rgba(255,149,0,.16);
        --wb-rood: #d70015; --wb-rood-bg: rgba(255,59,48,.12); --wb-blauw: #0071e3; --wb-blauw-bg: rgba(0,113,227,.10);
        --wb-paars: #8944ab; --wb-paars-bg: rgba(175,82,222,.14); --wb-grijs-bg: rgba(120,120,128,.14);
        --wb-ease: cubic-bezier(.32,.72,0,1);
        --wb-f: 1rem;
        font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", system-ui, sans-serif;
        color: var(--wb-tekst); letter-spacing: -.005em; font-size: var(--wb-f);
    }
    .wb.tv {
        --wb-tekst: #f5f5f7; --wb-tekst-2: #a1a1a6; --wb-tekst-3: #6e6e73;
        --wb-bg: #000; --wb-vlak: #1c1c1e; --wb-vlak-2: #232325; --wb-lijn: rgba(84,84,88,.55); --wb-vulling: rgba(118,118,128,.24);
        --wb-groen: #30d158; --wb-groen-bg: rgba(48,209,88,.18); --wb-oranje: #ff9f0a; --wb-oranje-bg: rgba(255,159,10,.18);
        --wb-rood: #ff453a; --wb-rood-bg: rgba(255,69,58,.18); --wb-blauw: #0a84ff; --wb-blauw-bg: rgba(10,132,255,.18);
        --wb-paars: #bf5af2; --wb-paars-bg: rgba(191,90,242,.2); --wb-grijs-bg: rgba(118,118,128,.28);
        --wb-f: clamp(14px, 1.05vw, 26px);
        background: var(--wb-bg); min-height: 100vh;
    }
    .wb * { box-sizing: border-box; }

    /* Kerncijfers */
    .wb-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .75em; margin-bottom: 1em; }
    .wb-kpi { background: var(--wb-vlak); border-radius: 1.1em; padding: .85em 1.1em; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .wb-kpi .w { font-size: 2.1em; font-weight: 700; letter-spacing: -.03em; line-height: 1.05; font-variant-numeric: tabular-nums; }
    .wb-kpi .l { font-size: .82em; color: var(--wb-tekst-2); font-weight: 500; margin-top: .15em; }
    .wb-kpi.oranje .w { color: var(--wb-oranje); } .wb-kpi.groen .w { color: var(--wb-groen); } .wb-kpi.rood .w { color: var(--wb-rood); } .wb-kpi.blauw .w { color: var(--wb-blauw); }

    /* Indeling: contracten links, totalen rechts */
    .wb-grid { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 1.15fr); gap: 1em; align-items: start; }
    .wb-kolomkop { display: flex; justify-content: space-between; align-items: baseline; gap: .75em; margin: 0 .15em .55em; }
    .wb-kolomkop h2 { font-size: 1.25em; font-weight: 700; letter-spacing: -.02em; margin: 0; }
    .wb-kolomkop span { color: var(--wb-tekst-2); font-size: .85em; }
    .wb-contracten { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 24em), 1fr)); gap: .75em; }

    /* Lijst: per contract een kop, daaronder één regel per subgroep (Wim 04-12-2026: regels i.p.v. kaarten) */
    .wb-lijst { background: var(--wb-vlak); border-radius: 1.1em; box-shadow: 0 1px 2px rgba(0,0,0,.04); overflow: hidden; }
    .wb-lijstkop, .wb-rij { display: grid; grid-template-columns: 4.2em minmax(0, 1fr) 11em 5.5em 13em; align-items: center; gap: 1em; padding: 0 1.2em; }
    .wb-lijstkop > span { font-size: .72em; }
    .wb-lijstkop { font-weight: 600; color: var(--wb-tekst-3); text-transform: uppercase; letter-spacing: .04em; padding-top: .8em; padding-bottom: .6em; border-bottom: 1px solid var(--wb-lijn); }
    .wb-lijstkop span:first-child, .wb-lijstkop span:nth-child(4) { text-align: center; } .wb-lijstkop span:last-child { text-align: right; }
    .wb-groep { position: relative; }
    .wb-groep + .wb-groep { border-top: 1px solid var(--wb-lijn); }
    .wb-groep::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: .3em; background: var(--wb-grijs-bg); }
    .wb-groep.te_laat::before { background: var(--wb-rood); } .wb-groep.nu::before { background: var(--wb-oranje); } .wb-groep.binnenkort::before { background: #ffcc00; } .wb-groep.klaar::before { background: var(--wb-groen); }
    .wb-groep.klaar { opacity: .6; }
    .wb-groepkop { display: flex; align-items: baseline; gap: .7em; padding: .75em 1.2em .35em; background: var(--wb-vlak-2); }
    .wb-groepkop .wb-datum { font-size: 1.15em; }
    .wb-groepkop .wb-wanneer { margin-left: 0; vertical-align: 0; }
    .wb-groepkop .wb-klant { font-weight: 600; color: var(--wb-tekst); font-size: .95em; max-width: none; flex: 1; min-width: 0; }
    .wb-groepkop .wb-contractnr { font-size: .8em; }
    .wb-groepteller { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .wb-groepteller small { color: var(--wb-tekst-3); font-weight: 600; font-size: .75em; }
    .wb-rij { padding-top: .5em; padding-bottom: .5em; position: relative; }
    .wb-rij + .wb-rij::before { content: ""; position: absolute; top: 0; left: 6.4em; right: 1.2em; height: 1px; background: var(--wb-lijn); transform: scaleY(.5); }
    .wb-rij.klaar { opacity: .55; }
    .wb-rij .wb-aantal { text-align: center; }
    .wb-rij .wb-wat { display: flex; align-items: baseline; gap: .6em; min-width: 0; }
    .wb-rij .wb-wat .naam { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
    .wb-rij .wb-wat .code { font-size: .78em; color: var(--wb-tekst-3); white-space: nowrap; flex-shrink: 0; }
    .wb-voortgangcel { display: flex; align-items: center; gap: .6em; }
    .wb-voortgangcel .wb-pips { margin: 0; flex-wrap: nowrap; }
    .wb-voortgangcel .wb-voortgang { flex: 1; margin: 0; display: block; }
    .wb-voortgangcel .tal { font-size: .8em; color: var(--wb-tekst-2); font-variant-numeric: tabular-nums; margin-left: auto; }
    .wb-rij .wb-zeven { background: none; padding: 0; min-width: 0; }
    @media (max-width: 900px) { .wb-lijstkop { display: none; } .wb-rij { grid-template-columns: 3em minmax(0, 1fr) auto; } .wb-rij .wb-voortgangcel, .wb-rij .wb-zeven { display: none; } .wb-groepkop { flex-wrap: wrap; } }

    /* Contractkaart */
    .wb-kaart { background: var(--wb-vlak); border-radius: 1.1em; padding: .9em 1em .6em; box-shadow: 0 1px 2px rgba(0,0,0,.04); position: relative; overflow: hidden; }
    .wb-kaart::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: .3em; background: var(--wb-grijs-bg); }
    .wb-kaart.te_laat::before { background: var(--wb-rood); } .wb-kaart.nu::before { background: var(--wb-oranje); } .wb-kaart.binnenkort::before { background: #ffcc00; }
    .wb-kaart.klaar { opacity: .62; } .wb-kaart.klaar::before { background: var(--wb-groen); }
    .wb-kaart-kop { display: flex; justify-content: space-between; align-items: flex-start; gap: .6em; margin-bottom: .35em; }
    .wb-datum { font-size: 1.35em; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .wb-wanneer { display: inline-block; font-size: .75em; font-weight: 600; padding: .12em .6em; border-radius: 999px; margin-left: .35em; vertical-align: .2em; background: var(--wb-grijs-bg); color: var(--wb-tekst-2); }
    .te_laat .wb-wanneer { background: var(--wb-rood-bg); color: var(--wb-rood); } .nu .wb-wanneer { background: var(--wb-oranje-bg); color: var(--wb-oranje); }
    .wb-klant { color: var(--wb-tekst-2); font-size: .86em; margin-top: .1em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 22em; }
    .wb-contractnr { font-size: .78em; color: var(--wb-tekst-3); font-variant-numeric: tabular-nums; }
    .wb-teller { text-align: right; white-space: nowrap; }
    .wb-teller .n { font-size: 1.35em; font-weight: 700; font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
    .wb-teller .n small { font-size: .62em; color: var(--wb-tekst-3); font-weight: 600; }
    .wb-teller .t { font-size: .72em; color: var(--wb-tekst-3); }

    /* Regel per subgroep */
    .wb-regel { display: grid; grid-template-columns: 3.1em minmax(0, 1fr) auto auto; align-items: center; gap: .7em; padding: .5em 0; position: relative; }
    .wb-zeven { text-align: center; min-width: 3.6em; padding: .2em .5em; border-radius: .7em; background: var(--wb-vulling); }
    .wb-zeven .n { font-size: 1.15em; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.1; }
    .wb-zeven .t { font-size: .66em; color: var(--wb-tekst-2); font-weight: 600; white-space: nowrap; }
    .wb-wie { text-align: right; }
    /* Controle (alleen in de app) */
    .wb-controle { background: var(--wb-vlak); border-radius: 1.1em; margin-top: 1em; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .wb-controle summary { cursor: pointer; padding: .9em 1.1em; font-weight: 600; list-style: none; display: flex; justify-content: space-between; gap: 1em; }
    .wb-controle summary::-webkit-details-marker { display: none; }
    .wb-controle summary span { color: var(--wb-tekst-2); font-weight: 500; font-size: .88em; }
    .wb-controle table { width: 100%; border-collapse: collapse; font-size: .86em; }
    .wb-controle th { text-align: left; font-size: .78em; font-weight: 600; color: var(--wb-tekst-2); padding: .5em .8em; border-bottom: 1px solid var(--wb-lijn); white-space: nowrap; }
    .wb-controle td { padding: .45em .8em; border-bottom: 1px solid var(--wb-lijn); font-variant-numeric: tabular-nums; }
    .wb-controle .r { text-align: right; } .wb-controle .nul { color: var(--wb-tekst-3); }
    .wb-controle tr.wp td { background: var(--wb-oranje-bg); } .wb-controle tr.te td { background: var(--wb-rood-bg); }
    .wb-regel + .wb-regel::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 1px; background: var(--wb-lijn); transform: scaleY(.5); }
    .wb-aantal { font-size: 1.4em; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; text-align: right; }
    .wb-aantal small { font-size: .6em; font-weight: 600; color: var(--wb-tekst-3); }
    .wb-wat { min-width: 0; }
    .wb-wat .naam { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wb-wat .code { font-size: .78em; color: var(--wb-tekst-3); font-variant-numeric: tabular-nums; }
    .wb-pips { display: flex; gap: .2em; margin-top: .3em; flex-wrap: wrap; max-width: 14em; }
    .wb-pip { width: .62em; height: .62em; border-radius: 50%; background: var(--wb-vulling); }
    .wb-pip.k { background: var(--wb-groen); } .wb-pip.r { box-shadow: inset 0 0 0 .14em var(--wb-paars); background: transparent; } .wb-pip.r.k { background: var(--wb-groen); box-shadow: none; }
    .wb-voortgang { height: .42em; border-radius: 999px; background: var(--wb-vulling); overflow: hidden; margin-top: .35em; }
    .wb-voortgang > span { display: block; height: 100%; background: var(--wb-groen); border-radius: inherit; transition: width .6s var(--wb-ease); }

    /* Status-chip */
    .wb-chip { display: inline-flex; align-items: center; gap: .35em; font-size: .78em; font-weight: 600; padding: .3em .7em; border-radius: 999px; white-space: nowrap; background: var(--wb-grijs-bg); color: var(--wb-tekst-2); }
    .wb-chip.toegewezen { background: var(--wb-blauw-bg); color: var(--wb-blauw); }
    .wb-chip.bezig { background: var(--wb-oranje-bg); color: var(--wb-oranje); }
    .wb-chip.bezig .stip { width: .55em; height: .55em; border-radius: 50%; background: currentColor; animation: wb-puls 1.6s ease-in-out infinite; }
    .wb-chip.klaar { background: var(--wb-groen-bg); color: var(--wb-groen); }
    .wb-chip.rep { background: var(--wb-paars-bg); color: var(--wb-paars); }
    @keyframes wb-puls { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: .35; transform: scale(.8); } }

    /* Zijkolom: totalen per subgroep */
    .wb-zij { background: var(--wb-vlak); border-radius: 1.1em; padding: .4em 1em; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .wb-tot { padding: .7em 0; position: relative; }
    .wb-tot + .wb-tot::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 1px; background: var(--wb-lijn); transform: scaleY(.5); }
    .wb-tot-kop { display: flex; justify-content: space-between; align-items: baseline; gap: .5em; }
    .wb-tot-kop .naam { font-weight: 600; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wb-tot-kop .n { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; font-size: 1.15em; }
    .wb-tot-kop .n small { color: var(--wb-tekst-3); font-size: .7em; font-weight: 600; }
    .wb-tot-sub { display: flex; justify-content: space-between; align-items: center; gap: .5em; margin-top: .35em; font-size: .8em; color: var(--wb-tekst-2); }
    .wb-select { font: inherit; font-size: .9em; border: 0; border-radius: 999px; padding: .3em 1.8em .3em .8em; background: var(--wb-vulling) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%236e6e73' stroke-width='1.5'/%3E%3C/svg%3E") no-repeat right .7em center; appearance: none; color: var(--wb-tekst); cursor: pointer; max-width: 12em; }

    .wb-leeg { background: var(--wb-vlak); border-radius: 1.1em; padding: 2.5em 1.5em; text-align: center; color: var(--wb-tekst-2); }
    .wb-leeg .groot { font-size: 1.6em; font-weight: 700; color: var(--wb-tekst); letter-spacing: -.02em; margin-bottom: .2em; }
    .wb-voet { color: var(--wb-tekst-3); font-size: .78em; margin-top: .8em; text-align: right; }

    /* Knoppen (in de app) */
    .wb-knop { display: inline-flex; align-items: center; justify-content: center; gap: .4em; border: 0; border-radius: 999px; padding: .55em 1.1em; font: inherit; font-size: .9em; font-weight: 600; cursor: pointer; text-decoration: none; background: var(--wb-vulling); color: var(--wb-tekst); transition: transform .1s ease-out, background-color .15s ease; }
    .wb-knop:hover { background: rgba(120,120,128,.2); color: var(--wb-tekst); }
    .wb-knop:active { transform: scale(.97); }
    .wb-knop.oranje { background: #ff6600; color: #fff; } .wb-knop.oranje:hover { background: #e65c00; color: #fff; }
    .wb-knop.groen { background: #34c759; color: #fff; } .wb-knop.groen:hover { background: #2fb350; color: #fff; }

    @media (max-width: 1100px) { .wb-grid { grid-template-columns: 1fr; } .wb-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 600px) { .wb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (prefers-reduced-motion: reduce) { .wb-chip.bezig .stip { animation: none; } .wb-knop:active { transform: none; } .wb-voortgang > span { transition: none; } }
</style>
