<?php
require 'config.php';

if (isset($_POST['sepete_ekle'])) {
    $id = (int)($_POST['urun_id'] ?? 0);
    if ($id > 0) {
        if (!isset($_SESSION['sepet'])) {
            $_SESSION['sepet'] = [];
        }
        $_SESSION['sepet'][$id] = ($_SESSION['sepet'][$id] ?? 0) + 1;
    }

    $kategori = trim($_POST['kategori'] ?? '');
    $ara = trim($_POST['ara'] ?? '');
    $query = ['sayfa' => 'menu', 'durum' => 'eklendi'];
    if ($kategori !== '') {
        $query['kategori'] = $kategori;
    }
    if ($ara !== '') {
        $query['ara'] = $ara;
    }

    header("Location: index.php?" . http_build_query($query) . "#icerik");
    exit;
}

if (isset($_GET['sepet_bosalt'])) {
    unset($_SESSION['sepet']);
    header("Location: index.php?sayfa=sepet#icerik");
    exit;
}

if (isset($_POST['siparis_ver'])) {
    $ad = htmlspecialchars(trim($_POST['musteri_adi'] ?? ''));
    $adres = htmlspecialchars(trim($_POST['adres'] ?? ''));
    $odeme = htmlspecialchars(trim($_POST['odeme_yontemi'] ?? ''));
    $toplam = (float)($_POST['toplam_tutar'] ?? 0);
    $detay = htmlspecialchars(trim($_POST['sepet_detay'] ?? ''));

    if ($ad !== '' && $adres !== '' && $toplam > 0) {
        $sorgu = $db->prepare(
            "INSERT INTO siparisler (musteri_adi, adres, odeme_yontemi, toplam_tutar, detay) VALUES (?, ?, ?, ?, ?)"
        );
        $sorgu->execute([$ad, $adres, $odeme, $toplam, $detay]);
        unset($_SESSION['sepet']);
        header("Location: index.php?sayfa=sepet&durum=siparis_ok#icerik");
        exit;
    }
}

if (isset($_POST['yorum_ekle'])) {
    $isim = htmlspecialchars(trim($_POST['isim'] ?? ''));
    $puan = max(1, min(5, (int)($_POST['puan'] ?? 5)));
    $yorum = htmlspecialchars(trim($_POST['yorum'] ?? ''));

    if ($isim !== '' && $yorum !== '') {
        $sorgu = $db->prepare("INSERT INTO yorumlar (isim, puan, yorum) VALUES (?, ?, ?)");
        $sorgu->execute([$isim, $puan, $yorum]);
        header("Location: index.php?sayfa=yorumlar&durum=yorum_ok#icerik");
        exit;
    }
}

if (isset($_POST['mesaj_gonder'])) {
    $isim = htmlspecialchars(trim($_POST['isim'] ?? ''));
    $eposta = filter_var(trim($_POST['eposta'] ?? ''), FILTER_SANITIZE_EMAIL);
    $mesaj = htmlspecialchars(trim($_POST['mesaj'] ?? ''));

    if ($isim !== '' && $eposta !== '' && $mesaj !== '') {
        $sorgu = $db->prepare("INSERT INTO mesajlar (isim, eposta, mesaj) VALUES (?, ?, ?)");
        $sorgu->execute([$isim, $eposta, $mesaj]);
        header("Location: index.php?sayfa=iletisim&durum=mesaj_ok#icerik");
        exit;
    }
}

header("Location: index.php?sayfa=ana");
exit;