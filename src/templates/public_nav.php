<?php $publicPage=basename($_SERVER['PHP_SELF']); $isCustomer=isset($_SESSION['id_pelanggan']); ?>
<nav class="public-nav"><div class="container public-nav-inner"><a class="brand brand-logo" href="landing.php" aria-label="AUTORA - Beranda"><img src="assets/img/autora-logo.png" alt="AUTORA"></a>
<div class="public-links d-none d-lg-flex align-items-center gap-4">
<a class="public-link <?=$publicPage==='landing.php'?'active':''?>" href="landing.php">Beranda</a>
<a class="public-link <?=$publicPage==='catalog.php'?'active':''?>" href="catalog.php">Katalog</a>
<a class="public-link <?=$publicPage==='tentang.php'?'active':''?>" href="tentang.php">Tentang</a>
<a class="public-link <?=$publicPage==='faq.php'?'active':''?>" href="faq.php">FAQ</a>
<?php if($isCustomer): ?>
<a class="public-link <?=$publicPage==='pelanggan_riwayat.php'?'active':''?>" href="pelanggan_riwayat.php">Riwayat</a>
<a class="public-link <?=$publicPage==='pelanggan_profil.php'?'active':''?>" href="pelanggan_profil.php">Profil</a>
<?php endif; ?>
</div>
<div class="public-actions d-none d-lg-flex align-items-center gap-3">
<?php if($isCustomer): ?>
<a class="btn-logout" href="logout.php" onclick="return confirm('Keluar dari akun?')">Keluar</a>
<?php else: ?>
<a class="public-link" href="login.php?role=pelanggan">Masuk</a><a class="btn btn-primary" href="register.php">Daftar</a>
<?php endif; ?>
</div>
<button class="btn btn-outline-secondary d-lg-none" type="button" aria-label="Buka menu" aria-expanded="false" onclick="const m=document.getElementById('publicMenuMobile');m.classList.toggle('open');this.setAttribute('aria-expanded',m.classList.contains('open'))">☰</button></div>
<div class="public-mobile-menu d-lg-none" id="publicMenuMobile">
<a href="landing.php">Beranda</a><a href="catalog.php">Katalog</a><a href="tentang.php">Tentang</a><a href="faq.php">FAQ</a>
<?php if(!$isCustomer): ?><a href="login.php?role=pelanggan">Masuk</a><a href="register.php">Daftar</a>
<?php else: ?><a href="pelanggan_riwayat.php">Riwayat</a><a href="pelanggan_profil.php">Profil</a><a href="logout.php">Keluar</a><?php endif; ?>
</div></nav>
