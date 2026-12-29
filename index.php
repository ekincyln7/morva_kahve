<?php
require 'config.php';

$sayfa = $_GET['sayfa'] ?? 'ana';
$izinli_sayfalar = ['ana', 'menu', 'sepet', 'yorumlar', 'iletisim'];
if (!in_array($sayfa, $izinli_sayfalar, true)) {
    $sayfa = 'ana';
}

$arama = isset($_GET['ara']) ? trim($_GET['ara']) : '';
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$kategoriler = ['Sıcak Kahve', 'Soğuk Kahve', 'Çekirdek', 'Tatlı'];

$urunler = [];
if ($sayfa === 'menu') {
    if ($arama !== '' && $kategori !== '') {
        $stmt = $db->prepare("SELECT * FROM urunler WHERE kategori = ? AND (ad LIKE ? OR aciklama LIKE ?)");
        $stmt->execute([$kategori, "%$arama%", "%$arama%"]);
        $urunler = $stmt->fetchAll();
    } elseif ($kategori !== '') {
        $stmt = $db->prepare("SELECT * FROM urunler WHERE kategori = ?");
        $stmt->execute([$kategori]);
        $urunler = $stmt->fetchAll();
    } elseif ($arama !== '') {
        $stmt = $db->prepare("SELECT * FROM urunler WHERE ad LIKE ? OR kategori LIKE ?");
        $stmt->execute(["%$arama%", "%$arama%"]);
        $urunler = $stmt->fetchAll();
    } else {
        $urunler = $db->query("SELECT * FROM urunler")->fetchAll();
    }
}

$yorumlar = [];
if ($sayfa === 'yorumlar') {
    $yorumlar = $db->query("SELECT * FROM yorumlar ORDER BY tarih DESC")->fetchAll();
}

$sepet_urunleri = [];
$toplam_tutar = 0;
$sepet_detay_text = "";
if (!empty($_SESSION['sepet'])) {
    foreach ($_SESSION['sepet'] as $id => $adet) {
        $stmt = $db->prepare("SELECT * FROM urunler WHERE id = ?");
        $stmt->execute([(int)$id]);
        $u = $stmt->fetch();
        if ($u) {
            $ara_toplam = $u['fiyat'] * $adet;
            $toplam_tutar += $ara_toplam;
            $sepet_urunleri[] = ['urun' => $u, 'adet' => $adet, 'ara_toplam' => $ara_toplam];
            $sepet_detay_text .= "{$u['ad']} ({$adet}x), ";
        }
    }
}

$sepet_adet = !empty($_SESSION['sepet']) ? array_sum($_SESSION['sepet']) : 0;
$durum_mesajlari = [
    'eklendi' => 'Ürün sepete eklendi!',
    'siparis_ok' => 'Siparişiniz başarıyla alındı! Teşekkür ederiz.',
    'yorum_ok' => 'Yorumunuz yayınlandı!',
    'mesaj_ok' => 'Mesajınız bize ulaştı, en kısa sürede döneceğiz.'
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Morva Kahve | Taze Kavrulmuş Lezzet</title>
    <link rel="stylesheet" href="style.css?v=5">
    <style>
        .nav-aktif {
            color: #a855f7 !important;
            text-decoration: underline !important;
            text-underline-offset: 6px;
        }
        body.dark {
            background: #130b1c !important;
            color: #f3e8ff !important;
        }
        body.dark header,
        body.dark .card,
        body.dark footer {
            background: #1f142d !important;
            color: #f3e8ff !important;
            border-color: #3b2454 !important;
        }
        body.dark .hero {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.18), rgba(245, 158, 11, 0.12)) !important;
        }
        body.dark input,
        body.dark textarea,
        body.dark select {
            background: #130b1c !important;
            color: #f3e8ff !important;
            border-color: #3b2454 !important;
        }
        body.dark nav a,
        body.dark h3,
        body.dark p,
        body.dark small,
        body.dark label {
            color: #f3e8ff !important;
        }
        body.dark .logo,
        body.dark h2,
        body.dark .hero h1 {
            color: #c084fc !important;
        }
        body.dark .price {
            color: #fbbf24 !important;
        }
    </style>
</head>
<body>

<header>
    <a href="index.php?sayfa=ana" class="logo" style="text-decoration:none;">☕ Morva Kahve</a>
    <nav>
        <a href="index.php?sayfa=ana#icerik" class="<?= $sayfa === 'ana' ? 'nav-aktif' : '' ?>">Ana Sayfa</a>
        <a href="index.php?sayfa=menu#icerik" class="<?= $sayfa === 'menu' ? 'nav-aktif' : '' ?>">Menü</a>
        <a href="index.php?sayfa=sepet#icerik" class="<?= $sayfa === 'sepet' ? 'nav-aktif' : '' ?>">Sepet (<?= $sepet_adet ?>)</a>
        <a href="index.php?sayfa=yorumlar#icerik" class="<?= $sayfa === 'yorumlar' ? 'nav-aktif' : '' ?>">Yorumlar</a>
        <a href="index.php?sayfa=iletisim#icerik" class="<?= $sayfa === 'iletisim' ? 'nav-aktif' : '' ?>">İletişim</a>
        <button type="button" id="temaBtn" class="btn">🌓 Tema</button>
    </nav>
</header>

<?php if (isset($_GET['durum']) && isset($durum_mesajlari[$_GET['durum']])): ?>
    <div class="alert"><?= htmlspecialchars($durum_mesajlari[$_GET['durum']]) ?></div>
<?php endif; ?>

<div id="icerik"></div>

<?php if ($sayfa === 'ana'): ?>
    <div class="hero">
        <h1>Morva Kahve Dünyasına Hoş Geldiniz</h1>
        <p>Özenle seçilmiş çekirdekler, el yapımı tatlılar ve kapınıza kadar taze kahve keyfi.</p><br>
        <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
            <a href="index.php?sayfa=menu#icerik" class="btn btn-accent">Menüyü Aç</a>
            <a href="index.php?sayfa=sepet#icerik" class="btn">Sepete Git (<?= $sepet_adet ?>)</a>
        </div>
    </div>

<?php elseif ($sayfa === 'menu'): ?>
    <section>
        <h2>Kahve & Tatlı Menümüz</h2>

        <div style="display:flex; justify-content:center; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
            <a href="index.php?sayfa=menu#icerik" class="btn <?= $kategori === '' ? 'btn-accent' : '' ?>">Tümü</a>
            <?php foreach ($kategoriler as $kat): ?>
                <a href="index.php?sayfa=menu&kategori=<?= urlencode($kat) ?>#icerik"
                   class="btn <?= $kategori === $kat ? 'btn-accent' : '' ?>">
                    <?= htmlspecialchars($kat) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="index.php#icerik" style="max-width: 400px; margin: 0 auto 30px; display: flex; gap: 10px;">
            <input type="hidden" name="sayfa" value="menu">
            <?php if ($kategori !== ''): ?>
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
            <?php endif; ?>
            <input type="text" name="ara" placeholder="Kahve veya kategori ara..." value="<?= htmlspecialchars($arama) ?>">
            <button type="submit" class="btn">Ara</button>
        </form>

        <div class="grid">
            <?php foreach ($urunler as $u): ?>
                <div class="card">
                    <div>
                        <img src="<?= htmlspecialchars($u['resim']) ?>" alt="<?= htmlspecialchars($u['ad']) ?>">
                        <small><?= htmlspecialchars($u['kategori']) ?></small>
                        <h3><?= htmlspecialchars($u['ad']) ?></h3>
                        <p><?= htmlspecialchars($u['aciklama']) ?></p>
                    </div>
                    <div>
                        <div class="price"><?= number_format((float)$u['fiyat'], 2) ?> ₺</div>
                        <form action="islem.php" method="POST">
                            <input type="hidden" name="urun_id" value="<?= (int)$u['id'] ?>">
                            <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                            <input type="hidden" name="ara" value="<?= htmlspecialchars($arama) ?>">
                            <button type="submit" name="sepete_ekle" class="btn" style="width:100%;">Sepete Ekle</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

<?php elseif ($sayfa === 'sepet'): ?>
    <section>
        <h2>Sepet & Ödeme</h2>
        <div class="card" style="max-width: 600px; margin: auto;">
            <?php if (empty($sepet_urunleri)): ?>
                <p style="text-align:center;">Sepetiniz şu an boş.</p><br>
                <div style="text-align:center;">
                    <a href="index.php?sayfa=menu#icerik" class="btn btn-accent">Menüye Git</a>
                </div>
            <?php else: ?>
                <?php foreach ($sepet_urunleri as $item): ?>
                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border); padding:8px 0;">
                        <span><?= htmlspecialchars($item['urun']['ad']) ?> (x<?= (int)$item['adet'] ?>)</span>
                        <strong><?= number_format((float)$item['ara_toplam'], 2) ?> ₺</strong>
                    </div>
                <?php endforeach; ?>
                <h3 style="text-align:right; margin: 15px 0; color: var(--accent);">Toplam: <?= number_format((float)$toplam_tutar, 2) ?> ₺</h3>

                <form action="islem.php" method="POST">
                    <input type="hidden" name="toplam_tutar" value="<?= htmlspecialchars((string)$toplam_tutar) ?>">
                    <input type="hidden" name="sepet_detay" value="<?= htmlspecialchars($sepet_detay_text) ?>">
                    <input type="text" name="musteri_adi" placeholder="Adınız Soyadınız" required>
                    <textarea name="adres" placeholder="Teslimat Adresiniz" required></textarea>
                    <label>Ödeme Yöntemi:</label>
                    <select name="odeme_yontemi" required>
                        <option value="Kredi / Banka Kartı (iyzico/PayTR)">Kredi / Banka Kartı (Online)</option>
                        <option value="Kapıda Nakit Ödeme">Kapıda Nakit Ödeme</option>
                        <option value="Kapıda Kredi Kartı">Kapıda Kredi Kartı</option>
                    </select>
                    <button type="submit" name="siparis_ver" class="btn btn-accent" style="width:100%;">Siparişi Onayla</button>
                </form>
                <div style="text-align:center; margin-top:10px;">
                    <a href="islem.php?sepet_bosalt=1" style="color:red; font-size:0.9rem;">Sepeti Boşalt</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php elseif ($sayfa === 'yorumlar'): ?>
    <section>
        <h2>Müşteri Yorumları</h2>
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
            <div class="card">
                <h3>Deneyimini Paylaş</h3>
                <form action="islem.php" method="POST">
                    <input type="text" name="isim" placeholder="Adınız" required>
                    <select name="puan">
                        <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                        <option value="4">⭐⭐⭐⭐ (4/5)</option>
                        <option value="3">⭐⭐⭐ (3/5)</option>
                    </select>
                    <textarea name="yorum" placeholder="Kahvelerimiz nasıldı?" required></textarea>
                    <button type="submit" name="yorum_ekle" class="btn">Yorum Gönder</button>
                </form>
            </div>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <?php foreach ($yorumlar as $y): ?>
                    <div class="card">
                        <strong><?= htmlspecialchars($y['isim']) ?> - <?= str_repeat('⭐', max(1, min(5, (int)$y['puan']))) ?></strong>
                        <p><?= htmlspecialchars($y['yorum']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

<?php elseif ($sayfa === 'iletisim'): ?>
    <section>
        <h2>Bize Ulaşın</h2>
        <div class="card" style="max-width: 600px; margin: auto;">
            <form action="islem.php" method="POST">
                <input type="text" name="isim" placeholder="Adınız Soyadınız" required>
                <input type="email" name="eposta" placeholder="E-posta Adresiniz" required>
                <textarea name="mesaj" placeholder="Mesajınız..." required></textarea>
                <button type="submit" name="mesaj_gonder" class="btn" style="width:100%;">Mesaj Gönder</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<footer>
    <p>&copy; 2026 Morva Kahve - Tüm Hakları Saklıdır.</p>
</footer>

<script>
    const temaBtn = document.getElementById('temaBtn');
    if (localStorage.getItem('morva_tema') === 'dark') {
        document.body.classList.add('dark');
    }
    if (temaBtn) {
        temaBtn.addEventListener('click', () => {
            document.body.classList.toggle('dark');
            localStorage.setItem(
                'morva_tema',
                document.body.classList.contains('dark') ? 'dark' : 'light'
            );
        });
    }
</script>

</body>
</html>