<?php
declare(strict_types=1);
$useLeaflet = $useLeaflet ?? false;
$useCharts  = $useCharts ?? false;
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a href="<?= e(url('index.php')) ?>" class="brand footer-brand">
          <div class="brand-mark"><i class="fa-solid fa-city"></i></div>
          <div class="brand-text">
            <strong>DAVANGERE SMART CIVIC</strong>
            <span>Smart Civic Complaint Management</span>
          </div>
        </a>
        <p class="footer-about">
          A centralized digital governance platform empowering citizens of Davangere to report civic issues, attach photographic evidence, and track transparent resolution across municipal departments.
        </p>
        <div class="d-flex gap-1 mt-2">
          <a href="https://www.mygov.in/" target="_blank" rel="noopener" class="btn btn-outline-light btn-sm">MyGov.in</a>
          <a href="https://pgportal.gov.in/" target="_blank" rel="noopener" class="btn btn-outline-light btn-sm">CPGRAMS</a>
        </div>
      </div>

      <div>
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Home</a></li>
          <li><a href="<?= e(url('about.php')) ?>"><i class="fa-solid fa-chevron-right"></i> About System</a></li>
          <li><a href="<?= e(url('services.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Civic Services</a></li>
          <li><a href="<?= e(url('track-complaint.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Track Complaint</a></li>
          <li><a href="<?= e(url('contact.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Contact Us</a></li>
        </ul>
      </div>

      <div>
        <h4>Citizen &amp; Portals</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('register.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Citizen Registration</a></li>
          <li><a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-chevron-right"></i> Citizen Login</a></li>
          <li><a href="<?= e(url('login.php?role=department_officer')) ?>"><i class="fa-solid fa-chevron-right"></i> Department Officer Portal</a></li>
          <li><a href="<?= e(url('login.php?role=field_officer')) ?>"><i class="fa-solid fa-chevron-right"></i> Field Officer Portal</a></li>
          <li><a href="<?= e(url('login.php?role=admin')) ?>"><i class="fa-solid fa-chevron-right"></i> Administrator Portal</a></li>
        </ul>
      </div>

      <div>
        <h4>Municipal Contact</h4>
        <ul class="footer-links footer-contact">
          <li><i class="fa-solid fa-location-dot"></i> <span>Mahanagara Palike Building, PB Road, Davangere, Karnataka 577002</span></li>
          <li><i class="fa-solid fa-phone"></i> <span>08192-234100 / 1800-425-3456</span></li>
          <li><i class="fa-solid fa-envelope"></i> <span>support@davangerecivic.gov.in</span></li>
          <li><i class="fa-solid fa-clock"></i> <span>Mon – Sat: 9:30 AM – 6:00 PM (Online 24x7)</span></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> Davangere Smart Civic System · All Rights Reserved.</span>
      <span>Inspired by Smart City Mission &amp; Digital India Governance Standards</span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="<?= e(url('assets/js/maps.js')) ?>"></script>
<?php endif; ?>
<?php if ($useCharts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
