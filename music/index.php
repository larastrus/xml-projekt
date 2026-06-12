<?php
    require_once __DIR__ . '/includes/functions.php';

    $pretraga = $_GET['pretraga'] ?? '';
    $zanrFilter = $_GET['zanr'] ?? '';

    if ($pretraga !== '') {
        $pjesme = pretraga($pretraga);
    } elseif ($zanrFilter !== '') {
        $pjesme = array_values(array_filter(dohvatiSvePjesme(), fn($p) => $p['zanr'] === $zanrFilter));
    } else {
        $pjesme = dohvatiSvePjesme();
    }

    $svePjesme = dohvatiSvePjesme();
    $sviZanrovi = array_values(array_unique(array_column($svePjesme, 'zanr')));
    sort($sviZanrovi);

    $prosjek = count($svePjesme) ? number_format(array_sum(array_column($svePjesme, 'ocjena')) / count($svePjesme), 1) : '0.0';
?>

<!DOCTYPE html>
    <html lang="hr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Music DB – XML projekt</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
    </head>
    <body>

    <header>
        <a href="index.php" class="brand">
            <div class="brand-icon">♫</div>
            <span>Music Database</span>
        </a>
        <nav>
            <a href="index.php">Početna</a>
            <a href="#pjesme">Pjesme</a>
            <a href="itunes.php">iTunes API</a>
            <a href="api/index.php">XML API</a>
            <a href="api/index.php?format=json">JSON API</a>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-inner">
            <div class="pill">XML projekt</div>

            <h1>
                Pregled glazbene kolekcije
                <br>
                <span>kroz XML podatke</span>
            </h1>

            <p>Pregledaj pjesme, pretraži izvođače i albume, filtriraj po žanru te prikaži podatke kroz XML i JSON API.</p>

            <div class="actions">
                <a href="#pjesme" class="btn primary">Pregledaj pjesme</a>
            </div>
        </div>
    </section>

    <section class="stats">
        <div class="stat">
            <b><?= count($svePjesme) ?></b>
            <span>Pjesama</span>
        </div>

        <div class="stat">
            <b><?= count($sviZanrovi) ?></b>
            <span>Žanrova</span>
        </div>

        <div class="stat">
            <b><?= $prosjek ?></b>
            <span>Prosječna ocjena</span>
        </div>
    </section>

    <main class="content" id="pjesme">
        <section class="panel">
            <div class="panel-top">
                <form class="filters" method="GET">
                    <input type="text" name="pretraga" placeholder="Pretraži pjesme, izvođače, albume..." value="<?= h($pretraga) ?>">

                    <button type="submit">Traži</button>

                    <select name="zanr" onchange="this.form.submit()">
                        <option value="">Svi žanrovi</option>

                        <?php foreach ($sviZanrovi as $z): ?>
                            <option value="<?= h($z) ?>" <?= $zanrFilter === $z ? 'selected' : '' ?>>
                                <?= h($z) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="section-head">
                <div>
                    <h2>Odabrane pjesme</h2>
                    <p>Prikazano je <?= count($pjesme) ?> rezultata iz XML datoteke.</p>
                </div>
            </div>

            <?php if (empty($pjesme)): ?>
                <div class="empty">
                    🎶 Nije pronađena nijedna pjesma.<br>
                    <a href="index.php" style="color:#e22d7f;font-weight:900">Prikaži sve pjesme</a>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($pjesme as $i => $p): ?>
                        <article class="song" onclick="prikaziPjesmu(<?= $p['id'] ?>)">
                            <div class="cover-wrap">
                                <img src="<?= h($p['cover']) ?>"
                                    alt="<?= h($p['naslov']) ?>"
                                    loading="lazy"
                                    style="opacity:0; transition: opacity .3s"
                                    onload="this.style.opacity=1"
                                    onerror="this.style.opacity=1; this.src='https://placehold.co/500x500/fff0f7/e22d7f?text=♪'">

                                <div class="rank"><?= $i + 1 ?></div>
                            </div>

                            <div class="song-body">
                                <h3><?= h($p['naslov']) ?></h3>

                                <div class="artist"><?= h($p['izvodjac']) ?></div>
                                <div class="album"><?= h($p['album']) ?></div>

                                <div class="chips">
                                    <span class="chip"><?= h($p['zanr']) ?></span>
                                </div>

                                <div class="meta">
                                    <span><?= $p['godina'] ?> · <?= formatirajTrajanje($p['trajanje']) ?></span>
                                    <span class="score">★ <?= $p['ocjena'] ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <div class="modal-overlay" id="modalOverlay" onclick="zatvoriModal(event)">
        <div class="modal">
            <button class="modal-close" onclick="zatvoriModal()">×</button>
            <div class="modal-top"></div>
            <div class="modal-body" id="modalBody"></div>
        </div>
    </div>

    <footer>
        Podatkovna povezanost i digitalna infrastruktura ·
        <a href="api/index.php">XML</a> ·
        <a href="api/index.php?format=json">JSON</a>
    </footer>

    <script>
    const pjesme = <?= json_encode($svePjesme, JSON_UNESCAPED_UNICODE) ?>;

    function esc(s) {
        return String(s ?? '').replace(/[&<>'"]/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        }[c]));
    }

    function prikaziPjesmu(id) {
        const p = pjesme.find(x => x.id === id);

        if (!p) {
            return;
        }

        const min = Math.floor(p.trajanje / 60);
        const sek = String(p.trajanje % 60).padStart(2, '0');

        document.getElementById('modalBody').innerHTML = `
            <img class="modal-cover" 
                src="${esc(p.cover)}" 
                alt="${esc(p.naslov)}" 
                onerror="this.src='https://via.placeholder.com/500x500/fff0f7/e22d7f?text=♪'">

            <div>
                <h2>${esc(p.naslov)}</h2>

                <div class="artist">♫ ${esc(p.izvodjac)}</div>

                <div class="chips" style="margin:14px 0">
                    <span class="chip">★ ${esc(p.ocjena)} / 10</span>
                    <span class="chip">${esc(p.godina)}</span>
                    <span class="chip">${min}:${sek}</span>
                    <span class="chip">${esc(p.zanr)}</span>
                </div>

                <p><b>Album:</b> ${esc(p.album)}</p>
                <p>${esc(p.opis)}</p>

                <div class="api-links">
                    <a href="api/index.php?id=${p.id}" target="_blank">XML prikaz</a>
                    <a href="api/index.php?id=${p.id}&format=json" target="_blank">JSON prikaz</a>
                </div>
            </div>
        `;

        document.getElementById('modalOverlay').classList.add('open');
    }

    function zatvoriModal(e) {
        if (!e || e.target.id === 'modalOverlay') {
            document.getElementById('modalOverlay').classList.remove('open');
        }
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            zatvoriModal();
        }
    });
    </script>

    </body>
</html>