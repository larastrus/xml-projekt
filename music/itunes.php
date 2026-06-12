<?php
    require_once __DIR__ . '/includes/functions.php';

    $upit = $_GET['upit'] ?? '';
    $rezultati = [];

    if ($upit !== '') {
        $rezultati = itunesPretraga($upit);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $podaci = [
            'naslov'   => $_POST['naslov'] ?? '',
            'izvodjac' => $_POST['izvodjac'] ?? '',
            'album'    => $_POST['album'] ?? '',
            'zanr'     => $_POST['zanr'] ?? '',
            'godina'   => $_POST['godina'] ?? 0,
            'trajanje' => $_POST['trajanje'] ?? 0,
            'ocjena'   => $_POST['ocjena'] ?? 0,
            'cover'    => $_POST['cover'] ?? '',
            'opis'     => $_POST['opis'] ?? ''
        ];

        dodajPjesmu($podaci);
        header('Location: index.php');
        exit;
    }
?>

<!DOCTYPE html>
<html lang="hr">
    <head>
        <meta charset="UTF-8">
        <title>iTunes API pretraga</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>

    <header>
        <a href="index.php" class="brand">
            <span class="brand-icon">♫</span>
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

    <main class="content">
        <section class="panel">
            <div class="panel-top">
                <h2>iTunes API pretraga</h2>
                <p>Upiši naziv pjesme ili izvođača, a aplikacija će dohvatiti podatke iz iTunes API-ja.</p>

                <form class="filters" method="GET">
                    <input type="text" name="upit" placeholder="npr. Queen Somebody to Love" value="<?= h($upit) ?>" required>
                    <button type="submit">Pretraži</button>
                    <a href="index.php" class="btn secondary">Natrag</a>
                </form>
            </div>

            <?php if ($upit !== '' && empty($rezultati)): ?>
                <div class="empty">Nema rezultata za taj upit.</div>
            <?php endif; ?>

            <?php if (!empty($rezultati)): ?>
                <div class="section-head">
                    <div>
                        <h2>Rezultati pretrage</h2>
                        <p>Pronađene pjesme možeš spremiti u svoju XML bazu.</p>
                    </div>
                </div>

                <div class="grid">
                    <?php foreach ($rezultati as $p): ?>
                        <article class="song">
                            <div class="cover-wrap">
                                <img src="<?= h($p['cover']) ?>" alt="<?= h($p['naslov']) ?>">
                            </div>

                            <div class="song-body">
                                <h3><?= h($p['naslov']) ?></h3>
                                <div class="artist"><?= h($p['izvodjac']) ?></div>
                                <div class="album"><?= h($p['album']) ?></div>

                                <span class="chip"><?= h($p['zanr']) ?></span>

                                <div class="meta">
                                    <span><?= h($p['godina']) ?> · <?= formatirajTrajanje($p['trajanje']) ?></span>
                                    <span class="score">API</span>
                                </div>

                                <form method="POST" style="margin-top:15px">
                                    <input type="hidden" name="naslov" value="<?= h($p['naslov']) ?>">
                                    <input type="hidden" name="izvodjac" value="<?= h($p['izvodjac']) ?>">
                                    <input type="hidden" name="album" value="<?= h($p['album']) ?>">
                                    <input type="hidden" name="zanr" value="<?= h($p['zanr']) ?>">
                                    <input type="hidden" name="godina" value="<?= h($p['godina']) ?>">
                                    <input type="hidden" name="trajanje" value="<?= h($p['trajanje']) ?>">
                                    <input type="hidden" name="ocjena" value="0">
                                    <input type="hidden" name="cover" value="<?= h($p['cover']) ?>">
                                    <input type="hidden" name="opis" value="<?= h($p['opis']) ?>">

                                    <button type="submit">Spremi u XML</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    </body>
</html>