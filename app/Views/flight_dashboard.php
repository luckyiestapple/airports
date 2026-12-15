<?php
/** @var list<array<string, mixed>> $aircraft */
/** @var list<array<string, mixed>> $schedules */
/** @var bool $storageAvailable */
/** @var string $pilotsAppUrl */
/** @var string $wisataAppUrl */
/** @var string|null $notice */
/** @var string|null $error */
/** @var array{pilots:?int,places:?int,schedules:int,pilotStatus:string,placeStatus:string} $integration */
$syncAircraft = array_values(array_filter(
    $aircraft,
    static fn (array $plane): bool => trim((string) ($plane['callsign'] ?? '')) !== ''
));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Operasional armada dan jadwal penerbangan GSG.">
    <meta name="csrf-name" content="<?= esc(csrf_token(), 'attr') ?>">
    <meta name="csrf-hash" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>GSG Flight Desk</title>
    <style>
        :root {
            color-scheme: dark;
            font-family: "Bahnschrift", "DIN Alternate", "Segoe UI", sans-serif;
            color: #eef0e7;
            background: #10191e;
            --surface: #19252b;
            --surface-raised: #202e34;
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
            background-color: #10191e;
            background-image: linear-gradient(rgba(141,174,170,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(141,174,170,.04) 1px, transparent 1px);
            background-size: 34px 34px;
        }

        a { color: inherit; }
        .topbar, main, footer { width: min(100% - 48px, 1240px); margin: 0 auto; }
        .topbar {
            display: flex;
            min-height: 72px;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 1px solid var(--line);
        }
        .brand { display: flex; align-items: center; gap: 11px; color: #eef0e7; text-decoration: none; }
        .brand-mark { display: grid; width: 38px; aspect-ratio: 1; place-items: center; background: var(--lime); color: #19252b; font-weight: 900; }
        .brand-name, .brand-subtitle { display: block; }
        .brand-name { font-size: .9rem; font-weight: 850; }
        .brand-subtitle { margin-top: 3px; color: var(--muted); font-size: .67rem; text-transform: uppercase; }
        .top-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 20px; }
        .top-actions a { color: #c5d0ca; font-size: .84rem; text-decoration: none; }
        .top-actions a:hover, .top-actions a:focus-visible { color: var(--lime); text-decoration: underline; text-underline-offset: 4px; }
        .logout-form { margin: 0; }
        .logout-form button { border: 0; padding: 8px 0; background: transparent; color: var(--amber); font: inherit; font-size: .82rem; cursor: pointer; }

        main { padding: 30px 0 52px; }
        .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 25px; padding: 8px 0 24px; }
        .eyebrow, .section-kicker { margin: 0 0 9px; color: var(--lime); font-size: .72rem; font-weight: 800; text-transform: uppercase; }
        h1 { margin: 0; font-size: 3.2rem; line-height: 1.02; }
        .intro { max-width: 580px; margin: 11px 0 0; color: #a4b2ac; line-height: 1.55; }
        .source-stamp { min-width: 180px; padding: 11px 14px; border-left: 2px solid var(--amber); background: rgba(240,173,108,.08); color: #f0c196; font-size: .74rem; font-weight: 750; line-height: 1.5; text-transform: uppercase; }
        .flash { margin: 0 0 18px; padding: 12px 15px; border-left: 3px solid var(--lime); background: rgba(215,238,131,.08); color: #e8f4bd; }
        .flash.error { border-color: var(--danger); background: rgba(241,142,120,.08); color: #ffc0b2; }

        .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1px; margin-bottom: 30px; background: var(--line); border: 1px solid var(--line); }
        .stat { min-height: 92px; padding: 16px 18px; background: #162127; }
        .stat span, .stat strong { display: block; }
        .stat span { color: var(--muted); font-size: .73rem; text-transform: uppercase; }
        .stat strong { margin-top: 8px; color: var(--lime); font-size: 1.55rem; }

        .section-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin: 32px 0 14px; }
        .section-head h2 { margin: 0; font-size: 1.45rem; }
        .section-head p { margin: 5px 0 0; color: var(--muted); font-size: .82rem; }
        .source-link { color: var(--amber); font-size: .8rem; text-underline-offset: 4px; }
        .action-button, button {
            min-height: 40px;
            padding: 9px 13px;
            border: 1px solid #53656b;
            border-radius: 2px;
            background: #233238;
            color: #eef0e7;
            font: inherit;
            font-size: .82rem;
            font-weight: 750;
            cursor: pointer;
        }
        .action-button.primary, button.primary { border-color: var(--lime); background: var(--lime); color: #1b2822; }
        .action-button:hover, button:hover { filter: brightness(1.1); }
        button:disabled { cursor: not-allowed; opacity: .5; }
        button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible, summary:focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }

        .live-panel { margin: 0 0 20px; padding: 17px; border: 1px solid var(--line); background: rgba(25,37,43,.9); }
        .live-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .live-panel h3 { margin: 0; font-size: .96rem; }
        .live-panel p { margin: 5px 0 0; color: var(--muted); font-size: .78rem; }
        #live-status { min-height: 20px; margin-top: 10px; color: var(--amber); font-size: .8rem; }
        .live-grid, .aircraft-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 11px; margin-top: 13px; }
        .live-card, .aircraft-card, .schedule-card { min-width: 0; padding: 15px; border: 1px solid var(--line); background: var(--surface-raised); }
        .live-card { border-top: 2px solid var(--lime); }
        .card-kicker { margin: 0; color: var(--lime); font-size: .7rem; font-weight: 800; text-transform: uppercase; }
        .live-card h4, .aircraft-card h3 { margin: 7px 0 4px; font-size: 1.05rem; overflow-wrap: anywhere; }
        .card-meta { margin: 0; color: #a4b2ac; font-size: .79rem; }
        .live-coordinates { margin: 12px 0; color: #c1ccc6; font-size: .78rem; }
        .track-form { margin: 0; }
        .track-form button { width: 100%; }

        .fleet-area { padding: 18px; border: 1px solid var(--line); background: rgba(22,33,39,.88); }
        .aircraft-card { display: flex; min-height: 200px; flex-direction: column; }
        .aircraft-card .card-meta { margin-top: 6px; }
        .card-actions { display: flex; align-items: center; gap: 12px; margin-top: auto; padding-top: 14px; }
        .card-actions details { flex: 1; }
        .card-actions summary { color: var(--amber); font-size: .78rem; font-weight: 750; cursor: pointer; }
        .delete-form { margin: 0; }
        .delete-form button { min-height: 32px; padding: 5px 8px; border-color: #664a48; background: transparent; color: #f1a08f; font-size: .74rem; }
        .edit-fields { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 9px; margin-top: 12px; }
        .edit-fields .wide { grid-column: 1 / -1; }
        .edit-fields button { width: 100%; }

        .schedule-layout { display: grid; grid-template-columns: minmax(0,1.3fr) minmax(290px,.7fr); gap: 16px; align-items: start; }
        .schedule-tools { display: grid; gap: 12px; }
        .schedule-list { display: grid; gap: 10px; }
        .schedule-card { border-left: 2px solid var(--amber); }
        .schedule-top { display: flex; justify-content: space-between; gap: 12px; }
        .flight-number { color: var(--amber); font-size: .74rem; font-weight: 850; }
        .status-chip { align-self: flex-start; padding: 4px 8px; background: rgba(215,238,131,.11); color: var(--lime); font-size: .68rem; font-weight: 800; text-transform: uppercase; }
        .route-line { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 12px; margin: 16px 0 12px; }
        .airport strong, .airport span { display: block; }
        .airport strong { font-size: 1.25rem; }
        .airport span { margin-top: 3px; color: var(--muted); font-size: .72rem; }
        .route-arrow { color: var(--amber); }
        .schedule-detail { display: flex; flex-wrap: wrap; gap: 9px 20px; color: #b6c3bd; font-size: .77rem; }
        .schedule-card .card-actions { margin-top: 12px; padding-top: 10px; border-top: 1px solid #3a4b51; }
        .schedule-form { padding: 18px; border: 1px solid var(--line); background: #19252b; }
        .schedule-form h3 { margin: 0 0 14px; font-size: 1rem; }
        .field { margin-bottom: 11px; }
        label { display: block; margin-bottom: 6px; color: #bdc9c3; font-size: .75rem; font-weight: 750; }
        input, select { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #4a5b62; border-radius: 2px; background: #111a1f; color: #eef0e7; font: inherit; font-size: .82rem; }
        input::placeholder { color: #778982; }
        .schedule-form button { width: 100%; }
        .form-help { margin: 9px 0 0; color: var(--muted); font-size: .74rem; line-height: 1.45; }
        .empty-state { grid-column: 1 / -1; padding: 24px 16px; border: 1px dashed #53656b; color: var(--muted); text-align: center; }
        footer { padding: 18px 0 30px; border-top: 1px solid var(--line); color: var(--muted); font-size: .75rem; }

        @media (max-width: 900px) {
            .aircraft-grid, .live-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .schedule-layout { grid-template-columns: 1fr; }
        }
        @media (max-width: 620px) {
            .topbar, main, footer { width: min(100% - 30px, 1240px); }
            .topbar { align-items: flex-start; flex-direction: column; padding: 15px 0; gap: 12px; }
            .top-actions { width: 100%; justify-content: space-between; gap: 10px; }
            .page-heading { align-items: flex-start; flex-direction: column; }
            h1 { font-size: 2.45rem; }
            .source-stamp { width: 100%; }
            .stats { grid-template-columns: 1fr; }
            .stat { min-height: 70px; }
            .aircraft-grid, .live-grid { grid-template-columns: 1fr; }
            .section-head, .live-panel-head { align-items: flex-start; flex-direction: column; }
            .fleet-area, .schedule-form { padding: 13px; }
            .edit-fields { grid-template-columns: 1fr; }
            .edit-fields .wide { grid-column: auto; }
            .route-line { gap: 7px; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= esc(site_url(), 'attr') ?>" aria-label="GSG Flight Desk">
        <span class="brand-mark">G</span>
        <span><span class="brand-name">GSG / FLIGHT DESK</span><span class="brand-subtitle">Armada & jadwal</span></span>
    </a>
    <nav class="top-actions" aria-label="Navigasi sistem">
        <a href="<?= esc(site_url('opensky-test'), 'attr') ?>">Uji koneksi OpenSky</a>
        <a href="<?= esc($pilotsAppUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Pilot Registry ↗</a>
        <a href="<?= esc($wisataAppUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Wisata ↗</a>
        <form class="logout-form" method="post" action="<?= esc(site_url('logout'), 'attr') ?>">
            <?= csrf_field() ?>
            <button type="submit">Keluar</button>
        </form>
    </nav>
</header>
<main>
    <section class="page-heading">
        <div>
            <p class="eyebrow">Pusat operasi / Indonesia</p>
            <h1>Armada & jadwal</h1>
            <p class="intro">Pantau posisi pesawat live dari jaringan ADS-B, kelola armada, dan catat jadwal penerbangan beserta sumbernya.</p>
        </div>
        <div class="source-stamp">Operasional GSG<br>Data langsung + catatan operator</div>
    </section>

    <?php if (is_string($notice) && $notice !== ''): ?><p class="flash" role="status"><?= esc($notice) ?></p><?php endif ?>
    <?php if (is_string($error) && $error !== ''): ?><p class="flash error" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if (! $storageAvailable): ?><p class="flash error" role="alert">Database belum tersambung atau migrasi Flight Operations belum dijalankan. Feed live tetap tersedia, tetapi perubahan belum dapat disimpan.</p><?php endif ?>

    <section class="stats" aria-label="Ringkasan armada dan jadwal">
        <div class="stat"><span>Pesawat tersimpan</span><strong><?= count($aircraft) ?></strong></div>
        <div class="stat"><span>Total jadwal</span><strong><?= count($schedules) ?></strong></div>
        <div class="stat"><span>Jadwal akan datang</span><strong><?= count(array_filter($schedules, static fn ($schedule): bool => strtotime((string) $schedule['departure_at']) >= time() && $schedule['status'] !== 'cancelled')) ?></strong></div>
    </section>

    <section class="live-panel" aria-label="Network overview dari ketiga aplikasi">
        <div class="live-panel-head">
            <div><h3>Network overview</h3><p>Data lintas service dibaca GSG dari API Pilot dan Wisata dengan credential server-side.</p></div>
        </div>
        <div class="live-grid">
            <article class="live-card"><p class="card-kicker">Pilot Registry</p><h4><?= $integration['pilots'] === null ? '—' : esc($integration['pilots']) ?> pilot</h4><p class="card-meta"><?= esc($integration['pilotStatus']) ?></p></article>
            <article class="live-card"><p class="card-kicker">Wisata</p><h4><?= $integration['places'] === null ? '—' : esc($integration['places']) ?> tempat</h4><p class="card-meta"><?= esc($integration['placeStatus']) ?></p></article>
            <article class="live-card"><p class="card-kicker">GSG Flight Desk</p><h4><?= esc((string) $integration['schedules']) ?> jadwal</h4><p class="card-meta">Database GSG lokal</p></article>
        </div>
    </section>

    <section aria-labelledby="fleet-title">
        <div class="section-head">
            <div><p class="section-kicker">Armada / 01</p><h2 id="fleet-title">Pesawat terpantau</h2><p>Rekam ICAO24 dari posisi ADS-B live; data tidak dibuat dari contoh.</p></div>
            <button class="action-button primary" id="load-live" type="button">Cari pesawat live</button>
        </div>
        <div class="live-panel" id="live-panel" hidden>
            <div class="live-panel-head"><div><h3>Lalu lintas udara Indonesia</h3><p>Empat area pantau · cache 15 menit.</p></div></div>
            <p id="live-status" aria-live="polite"></p>
            <div id="live-results" class="live-grid"></div>
        </div>
        <div class="fleet-area">
            <?php if ($aircraft === []): ?>
                <div class="empty-state">Belum ada pesawat di armada. Cari posisi live untuk menambahkan rekaman bersumber.</div>
            <?php else: ?>
                <div class="aircraft-grid">
                    <?php foreach ($aircraft as $plane): ?>
                        <article class="aircraft-card">
                            <p class="card-kicker">ICAO24 / <?= esc($plane['icao24']) ?></p>
                            <h3><?= esc($plane['callsign'] ?: 'Callsign belum tersedia') ?></h3>
                            <p class="card-meta"><?= esc($plane['origin_country'] ?: 'Negara tidak diketahui') ?><?= $plane['category'] !== null ? ' · Kategori OpenSky ' . esc($plane['category']) : '' ?></p>
                            <a class="source-link" href="<?= esc($plane['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Lihat sumber ↗</a>
                            <div class="card-actions">
                                <details>
                                    <summary>Ubah data</summary>
                                    <form class="edit-fields" method="post" action="<?= esc(site_url('aircraft/' . (int) $plane['aircraft_id'] . '/update'), 'attr') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="icao24" value="<?= esc($plane['icao24'], 'attr') ?>">
                                        <input type="hidden" name="category" value="<?= esc($plane['category'] ?? '', 'attr') ?>">
                                        <div><label>Callsign</label><input name="callsign" maxlength="12" value="<?= esc($plane['callsign'] ?? '', 'attr') ?>"></div>
                                        <div><label>Negara</label><input name="origin_country" maxlength="80" value="<?= esc($plane['origin_country'] ?? '', 'attr') ?>"></div>
                                        <div class="wide"><label>URL sumber</label><input type="url" name="source_url" required value="<?= esc($plane['source_url'], 'attr') ?>"></div>
                                        <button class="primary wide" type="submit">Simpan perubahan</button>
                                    </form>
                                </details>
                                <form class="delete-form" method="post" action="<?= esc(site_url('aircraft/' . (int) $plane['aircraft_id'] . '/delete'), 'attr') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit">Hapus</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </section>

    <section aria-labelledby="schedule-title">
        <div class="section-head">
            <div><p class="section-kicker">Dispatch / 02</p><h2 id="schedule-title">Jadwal penerbangan</h2><p>Sinkronkan dari API gratis atau masukkan manual dengan sumber jadwal.</p></div>
            <a class="source-link" href="https://airlabs.co/docs/schedules" target="_blank" rel="noopener noreferrer">AirLabs Schedules ↗</a>
        </div>
        <div class="schedule-layout">
            <div class="schedule-list">
                <?php if ($schedules === []): ?>
                    <div class="empty-state">Belum ada jadwal tersimpan. Tambahkan jadwal dengan nomor penerbangan dan sumber publik.</div>
                <?php else: ?>
                    <?php foreach ($schedules as $schedule): ?>
                        <article class="schedule-card">
                            <div class="schedule-top">
                                <span class="flight-number"><?= esc($schedule['flight_number']) ?> · <?= esc($schedule['callsign'] ?: $schedule['icao24']) ?></span>
                                <span class="status-chip"><?= esc($schedule['status']) ?></span>
                            </div>
                            <div class="route-line">
                                <div class="airport"><strong><?= esc($schedule['origin_airport']) ?></strong><span>Keberangkatan</span></div>
                                <span class="route-arrow" aria-hidden="true">&#8594;</span>
                                <div class="airport"><strong><?= esc($schedule['destination_airport']) ?></strong><span>Kedatangan</span></div>
                            </div>
                            <div class="schedule-detail">
                                <span>Berangkat <?= esc(substr((string) $schedule['departure_at'], 0, 16)) ?> UTC</span>
                                <span>Tiba <?= esc(substr((string) $schedule['arrival_at'], 0, 16)) ?> UTC</span>
                                <a class="source-link" href="<?= esc($schedule['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Sumber ↗</a>
                            </div>
                            <div class="card-actions">
                                <details>
                                    <summary>Edit jadwal</summary>
                                    <form class="edit-fields" method="post" action="<?= esc(site_url('schedules/' . (int) $schedule['schedule_id'] . '/update'), 'attr') ?>">
                                        <?= csrf_field() ?>
                                        <div><label>Nomor penerbangan</label><input name="flight_number" required maxlength="16" value="<?= esc($schedule['flight_number'], 'attr') ?>"></div>
                                        <div><label>Pesawat</label><select name="aircraft_id" required><?php foreach ($aircraft as $plane): ?><option value="<?= (int) $plane['aircraft_id'] ?>" <?= (int) $plane['aircraft_id'] === (int) $schedule['aircraft_id'] ? 'selected' : '' ?>><?= esc($plane['icao24'] . ' · ' . ($plane['callsign'] ?: 'tanpa callsign')) ?></option><?php endforeach ?></select></div>
                                        <div><label>Asal (ICAO/IATA)</label><input name="origin_airport" required maxlength="8" value="<?= esc($schedule['origin_airport'], 'attr') ?>"></div>
                                        <div><label>Tujuan (ICAO/IATA)</label><input name="destination_airport" required maxlength="8" value="<?= esc($schedule['destination_airport'], 'attr') ?>"></div>
                                        <div><label>Berangkat UTC</label><input type="datetime-local" name="departure_at" required value="<?= esc(str_replace(' ', 'T', substr((string) $schedule['departure_at'], 0, 16)), 'attr') ?>"></div>
                                        <div><label>Tiba UTC</label><input type="datetime-local" name="arrival_at" required value="<?= esc(str_replace(' ', 'T', substr((string) $schedule['arrival_at'], 0, 16)), 'attr') ?>"></div>
                                        <div><label>Status</label><select name="status"><option value="scheduled" <?= $schedule['status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option><option value="delayed" <?= $schedule['status'] === 'delayed' ? 'selected' : '' ?>>Delayed</option><option value="cancelled" <?= $schedule['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option><option value="completed" <?= $schedule['status'] === 'completed' ? 'selected' : '' ?>>Completed</option></select></div>
                                        <div class="wide"><label>URL sumber jadwal</label><input type="url" name="source_url" required value="<?= esc($schedule['source_url'], 'attr') ?>"></div>
                                        <button class="primary wide" type="submit">Simpan jadwal</button>
                                    </form>
                                </details>
                                <form class="delete-form" method="post" action="<?= esc(site_url('schedules/' . (int) $schedule['schedule_id'] . '/delete'), 'attr') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit">Hapus</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach ?>
                <?php endif ?>
            </div>

            <div class="schedule-tools">
                <form class="schedule-form" method="post" action="<?= esc(site_url('schedules/import'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <h3>Sinkronisasi otomatis · AirLabs</h3>
                    <div class="field">
                        <label for="sync-aircraft">Pesawat / callsign</label>
                        <select id="sync-aircraft" name="aircraft_id" required <?= $syncAircraft === [] ? 'disabled' : '' ?>>
                            <option value="">Pilih pesawat dengan callsign</option>
                            <?php foreach ($syncAircraft as $plane): ?>
                                <option value="<?= (int) $plane['aircraft_id'] ?>"><?= esc($plane['icao24'] . ' · ' . $plane['callsign']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <button class="primary" type="submit" <?= $syncAircraft === [] ? 'disabled' : '' ?>>Ambil / perbarui jadwal</button>
                    <p class="form-help">Perlu API key gratis AirLabs di environment <code>AIRLABS_API_KEY</code>. Sinkronisasi mencari callsign pesawat terpilih; cakupan jadwal maksimal sekitar 10 jam ke depan. Jadwal manual tidak ditimpa.</p>
                </form>

                <form class="schedule-form" method="post" action="<?= esc(site_url('schedules'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <h3>Tambah jadwal manual</h3>
                    <div class="field"><label for="flight-number">Nomor penerbangan</label><input id="flight-number" name="flight_number" maxlength="16" placeholder="Contoh: GA402" required></div>
                    <div class="field"><label for="schedule-aircraft">Pesawat</label><select id="schedule-aircraft" name="aircraft_id" required <?= $aircraft === [] ? 'disabled' : '' ?>><option value="">Pilih pesawat</option><?php foreach ($aircraft as $plane): ?><option value="<?= (int) $plane['aircraft_id'] ?>"><?= esc($plane['icao24'] . ' · ' . ($plane['callsign'] ?: 'tanpa callsign')) ?></option><?php endforeach ?></select></div>
                    <div class="field"><label for="origin-airport">Bandara asal (ICAO/IATA)</label><input id="origin-airport" name="origin_airport" maxlength="8" placeholder="Contoh: WIII" required></div>
                    <div class="field"><label for="destination-airport">Bandara tujuan (ICAO/IATA)</label><input id="destination-airport" name="destination_airport" maxlength="8" placeholder="Contoh: WADD" required></div>
                    <div class="field"><label for="departure-at">Waktu berangkat (UTC)</label><input id="departure-at" type="datetime-local" name="departure_at" required></div>
                    <div class="field"><label for="arrival-at">Waktu tiba (UTC)</label><input id="arrival-at" type="datetime-local" name="arrival_at" required></div>
                    <div class="field"><label for="schedule-status">Status</label><select id="schedule-status" name="status"><option value="scheduled">Scheduled</option><option value="delayed">Delayed</option><option value="cancelled">Cancelled</option><option value="completed">Completed</option></select></div>
                    <div class="field"><label for="schedule-source">URL sumber jadwal</label><input id="schedule-source" type="url" name="source_url" placeholder="Tautan resmi operator" required></div>
                    <button class="primary" type="submit" <?= $aircraft === [] ? 'disabled' : '' ?>>Simpan jadwal</button>
                    <p class="form-help">Kode bandara dapat diverifikasi melalui OurAirports. Input manual tetap tersedia kapan saja.</p>
                </form>
            </div>
        </div>
    </section>
</main>
<footer>Posisi pesawat: <a href="https://www.adsb.lol/" target="_blank" rel="noopener noreferrer">ADSB.lol</a> (ODbL 1.0), OpenSky Network sebagai cadangan · Jadwal: AirLabs (kuota gratis terbatas) atau input manual</footer>
<script>
    const liveButton = document.getElementById('load-live');
    const livePanel = document.getElementById('live-panel');
    const liveStatus = document.getElementById('live-status');
    const liveResults = document.getElementById('live-results');
    const csrfName = document.querySelector('meta[name="csrf-name"]').content;
    const csrfHash = document.querySelector('meta[name="csrf-hash"]').content;
    const liveAircraftUrl = <?= json_encode(site_url('flight-source/live'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const createAircraftUrl = <?= json_encode(site_url('aircraft'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    function addField(form, name, value) {
        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        field.value = value ?? '';
        form.append(field);
    }

    function showLiveAircraft(records, source) {
        liveResults.replaceChildren();
        if (records.length === 0) {
            liveStatus.textContent = `Tidak ada pesawat yang dikembalikan untuk area ini · ${source}`;
            return;
        }

        liveStatus.textContent = `${records.length} pesawat terdeteksi · ${source}`;
        records.forEach((plane) => {
            const card = document.createElement('article');
            card.className = 'live-card';
            const kicker = document.createElement('p');
            kicker.className = 'card-kicker';
            kicker.textContent = `ICAO24 / ${plane.icao24}`;
            const heading = document.createElement('h4');
            heading.textContent = plane.callsign || 'Callsign belum tersedia';
            const country = document.createElement('p');
            country.className = 'card-meta';
            country.textContent = plane.origin_country || 'Negara tidak diketahui';
            const coordinates = document.createElement('p');
            coordinates.className = 'live-coordinates';
            coordinates.textContent = plane.latitude === null || plane.longitude === null
                ? (plane.on_ground ? 'Di darat · posisi tidak tersedia' : 'Posisi tidak tersedia')
                : `${plane.latitude.toFixed(3)}, ${plane.longitude.toFixed(3)} · ${plane.altitude_m === null ? 'ketinggian —' : `${Math.round(plane.altitude_m)} m`}`;
            const form = document.createElement('form');
            form.method = 'post';
            form.action = createAircraftUrl;
            form.className = 'track-form';
            addField(form, csrfName, csrfHash);
            addField(form, 'icao24', plane.icao24);
            addField(form, 'callsign', plane.callsign);
            addField(form, 'origin_country', plane.origin_country);
            addField(form, 'category', plane.category);
            addField(form, 'source_url', plane.source_url);
            const track = document.createElement('button');
            track.type = 'submit';
            track.className = 'primary';
            track.textContent = 'Tambahkan ke armada';
            form.append(track);
            card.append(kicker, heading, country, coordinates, form);
            liveResults.append(card);
        });
    }

    liveButton.addEventListener('click', async () => {
        livePanel.hidden = false;
        liveButton.disabled = true;
        liveStatus.textContent = 'Menghubungi sumber posisi pesawat...';
        liveResults.replaceChildren();
        try {
            const response = await fetch(liveAircraftUrl, { headers: { Accept: 'application/json' } });
            const contentType = response.headers.get('content-type') || '';
            let payload;
            try {
                payload = await response.json();
            } catch {
                console.error('[flight-source/live] Non-JSON response:', {
                    status: response.status,
                    contentType: contentType || '(missing)',
                });
                throw new Error(`Server mengirim respons tidak valid (HTTP ${response.status}).`);
            }

            if (!response.ok) {
                const diagnostic = payload?.diagnostic;
                const diagnosticCode = typeof diagnostic?.code === 'string' ? diagnostic.code : null;
                const providerDetails = Object.entries(diagnostic?.providers || {})
                    .flatMap(([provider, details]) => {
                        const entries = Array.isArray(details) ? details : [details];
                        return entries.map((item) => [
                            provider,
                            typeof item?.stage === 'string' ? item.stage : null,
                            typeof item?.code === 'string' ? item.code : null,
                            Number.isInteger(item?.curl_code) ? `cURL ${item.curl_code}` : null,
                            Number.isInteger(item?.upstream_status) ? `HTTP ${item.upstream_status}` : null,
                            Number.isInteger(item?.retry_after_seconds)
                                ? `coba lagi sekitar ${Math.ceil(item.retry_after_seconds / 60)} menit`
                                : null,
                        ].filter(Boolean).join(' '));
                    });
                console.error('[flight-source/live] Request failed:', {
                    status: response.status,
                    diagnostic: diagnostic || null,
                });
                const message = payload?.message || 'Sumber posisi pesawat gagal dihubungi.';
                const details = [diagnosticCode, ...providerDetails].filter(Boolean).join(' · ');
                throw new Error(details ? `${message} Diagnosis: ${details}.` : message);
            }
            showLiveAircraft(payload?.data || [], payload?.source || 'sumber tidak diketahui');
        } catch (error) {
            console.error('[flight-source/live] Request error:', error);
            liveStatus.textContent = error instanceof Error ? error.message : 'Sumber posisi pesawat gagal dihubungi.';
        } finally {
            liveButton.disabled = false;
        }
    });
</script>
</body>
</html>