<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Uji koneksi server ke OpenSky Network.">
    <title>Uji OpenSky · GSG Flight Desk</title>
    <style>
        :root {
            color-scheme: dark;
            font-family: "Bahnschrift", "DIN Alternate", "Segoe UI", sans-serif;
            color: #eef0e7;
            background: #10191e;
            --surface: #19252b;
            --line: #34434a;
            --muted: #9caaa4;
            --lime: #d7ee83;
            --amber: #f0ad6c;
            --danger: #f18e78;
        }

        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            background-image: linear-gradient(rgba(141,174,170,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(141,174,170,.04) 1px, transparent 1px);
            background-size: 34px 34px;
        }
        a { color: inherit; }
        .topbar, main, footer { width: min(100% - 48px, 1000px); margin: 0 auto; }
        .topbar {
            display: flex;
            min-height: 72px;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 1px solid var(--line);
        }
        .brand { color: #eef0e7; font-weight: 850; text-decoration: none; }
        .topbar a:last-child { color: var(--lime); }
        main { padding: 48px 0; }
        .eyebrow { margin: 0 0 9px; color: var(--lime); font-size: .75rem; font-weight: 800; text-transform: uppercase; }
        h1 { margin: 0; font-size: clamp(2rem, 7vw, 3.2rem); }
        .intro { max-width: 700px; color: #a4b2ac; line-height: 1.6; }
        .panel { margin-top: 24px; padding: 22px; border: 1px solid var(--line); background: rgba(25,37,43,.96); }
        .panel p { color: var(--muted); line-height: 1.55; }
        button {
            min-height: 42px;
            padding: 10px 16px;
            border: 1px solid var(--lime);
            border-radius: 2px;
            background: var(--lime);
            color: #1b2822;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
        }
        button:disabled { cursor: wait; opacity: .6; }
        button:focus-visible, a:focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }
        #status { min-height: 1.5em; margin: 18px 0 8px; color: var(--amber); font-weight: 750; }
        #details { overflow-wrap: anywhere; color: #dce5df; }
        #details ul { padding-left: 22px; color: #a4b2ac; }
        footer { padding: 0 0 30px; color: var(--muted); font-size: .8rem; }
        @media (max-width: 600px) {
            .topbar, main, footer { width: min(100% - 30px, 1000px); }
            .panel { padding: 16px; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= esc(site_url(), 'attr') ?>">GSG / FLIGHT DESK</a>
    <a href="<?= esc(site_url(), 'attr') ?>">Kembali ke dashboard</a>
</header>
<main>
    <p class="eyebrow">Diagnostik koneksi server</p>
    <h1>Uji koneksi OpenSky</h1>
    <p class="intro">Tes ini mengirim satu request data dari server Railway ke OpenSky Network. Jika OAuth client tersedia, server mengambil token (atau memakai token yang masih tersimpan sementara) sebelum request data. Cache posisi dilewati; hasilnya tidak disimpan ke armada. Klik tombol sekali untuk tes, lalu cek Railway application logs bila gagal.</p>
    <section class="panel" aria-labelledby="test-heading">
        <h2 id="test-heading">Satu request langsung</h2>
        <p>Tes menggunakan endpoint dan area Indonesia yang sama dengan feed OpenSky. Tanpa OAuth client, koneksi diuji secara anonim. Tes tidak berjalan otomatis atau berulang.</p>
        <button id="run-test" type="button">Jalankan satu tes OpenSky</button>
        <p id="status" role="status" aria-live="polite"></p>
        <div id="details"></div>
    </section>
</main>
<footer>OpenSky Network · Hasil koneksi server, bukan koneksi browser langsung.</footer>
<script>
    const testButton = document.getElementById('run-test');
    const status = document.getElementById('status');
    const details = document.getElementById('details');
    const testUrl = <?= json_encode($testUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    testButton.addEventListener('click', async () => {
        testButton.disabled = true;
        status.textContent = 'Menjalankan satu request dari server...';
        details.replaceChildren();

        try {
            const response = await fetch(testUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error(`Server mengirim respons bukan JSON (HTTP ${response.status}).`);
            }

            if (!result.success) {
                status.textContent = `Koneksi gagal · HTTP aplikasi ${response.status}`;
                const list = document.createElement('ul');
                (result.diagnostics || []).forEach((diagnostic) => {
                    const item = document.createElement('li');
                    const detailsText = [
                        diagnostic.stage,
                        diagnostic.code,
                        Number.isInteger(diagnostic.curl_code) ? `cURL ${diagnostic.curl_code}` : null,
                        Number.isInteger(diagnostic.upstream_status) ? `upstream HTTP ${diagnostic.upstream_status}` : null,
                    ].filter(Boolean).join(' · ');
                    item.textContent = detailsText || 'Diagnosis tidak tersedia';
                    list.append(item);
                });
                details.append(list);
                console.error('[opensky-test] Connection failed:', result);
                return;
            }

            status.textContent = 'Koneksi OpenSky berhasil.';
            const summary = document.createElement('p');
            summary.textContent = `Upstream HTTP ${result.upstream_status} · ${result.authentication} · ${result.elapsed_ms} ms · ${result.aircraft_count} posisi · ${result.country_count} negara`;
            details.append(summary);

            if (result.sample?.length) {
                const list = document.createElement('ul');
                result.sample.forEach((aircraft) => {
                    const item = document.createElement('li');
                    item.textContent = [
                        aircraft.icao24,
                        aircraft.callsign || 'Callsign tidak tersedia',
                        aircraft.origin_country || 'Negara tidak tersedia',
                    ].join(' · ');
                    list.append(item);
                });
                details.append(list);
            }
            console.info('[opensky-test] Connection succeeded:', result);
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'Tes koneksi gagal dijalankan.';
            console.error('[opensky-test] Request error:', error);
        } finally {
            testButton.disabled = false;
        }
    });
</script>
</body>
</html>
