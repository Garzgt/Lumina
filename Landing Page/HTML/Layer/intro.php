<?php # intro.php 
?>
<link rel="stylesheet" href="Landing Page/assets/css/intro.css">

<section class="intro">
    <div class="container intro-content">
        <div class="row align-items-center">

            <!-- Left logo -->
            <div class="col-lg-2 col-md-12 text-center text-lg-start mb-4 mb-lg-0">
                <img src="Landing Page/assets/img/lumina_logo.png" alt="Lumina Logo" class="intro-logo img-fluid">
            </div>

            <!-- Center text block -->
            <div class="col-lg-6 col-md-12 text-center text-lg-start">
                <h1 class="text-uppercase fw-bold">Gary Nochsfsgie</h1>
                <h4 class="fw-semibold">Shining A Light On Academic Excellence</h4>
                <p>Academic Achiever Recognition and Ranking System for Pampanga State University</p>

                <!-- Action buttons -->
                <div class="button-group">
                    <button class="btn btn-custom buttonRegister" data-bs-toggle="modal" data-bs-target="#registerModal">Register</button>
                    <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#loginModal">Login</button>
                   <a href="admin/rankings/top25.php" target="_blank" class="btn btn-custom">View Top Achievers</a>
                </div>
            </div>

            <!-- Partner logos -->
            <div class="col-lg-4 col-md-12 mt-5 mt-lg-0 d-flex justify-content-center align-items-center flex-wrap gap-3 partner-logos">
                <img src="Landing Page/assets/img/psu_logo.png"
                    alt="Pampanga State University Logo"
                    class="school-logo img-fluid">
                <img src="Landing Page/assets/img/bagong_logo.png"
                    alt="Bagong Pilipinas Logo"
                    class="school-logo img-fluid">
            </div>

        </div>
    </div>
</section>
<?php # end intro.php 
?>