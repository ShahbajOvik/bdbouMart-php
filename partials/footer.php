    <footer>
        <div class="footer py-4">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="footer-menu text-center mb-3">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item"><a href="#">About Us</a></li>
                                <li class="list-inline-item"><a href="#">Delivery Policy</a></li>
                                <li class="list-inline-item"><a href="#">Return Policy</a></li>
                            </ul>
                        </div>
                        <div class="social_links text-center mb-3">
                            <ul class="list-inline mb-0">
                                <li class="list-inline-item"><a class="facebook" href="#"><i class="fa-brands fa-facebook-f"></i></a></li>
                                <li class="list-inline-item"><a class="twitter" href="#"><i class="fa-brands fa-twitter"></i></a></li>
                                <li class="list-inline-item"><a class="instagram" href="#"><i class="fa-brands fa-instagram"></i></a></li>
                                <li class="list-inline-item"><a class="youtube" href="#"><i class="fa-brands fa-youtube"></i></a></li>
                            </ul>
                        </div>
                        <div class="copyright_text text-center">
                            <p class="mb-0"><i class="fa-regular fa-copyright"></i> <?= date('Y') ?> <a href="index.php"><?= SITE_NAME ?></a>. All Rights Reserved.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Mobile category menu toggle
    $('#cat_menu_mobile_btn').on('click', function() {
        $('#cat_menu_mobile').toggleClass('open');
        $('#search_form_mobile').removeClass('open');
    });
    // Mobile search toggle
    $('#search_mobile_btn').on('click', function() {
        $('#search_form_mobile').toggleClass('open');
        $('#cat_menu_mobile').removeClass('open');
    });
    // Close search
    $('.search_btnclose').on('click', function() {
        $('#search_form_mobile').removeClass('open');
    });
    // Close menus when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#cat_menu_mobile_btn, #cat_menu_mobile').length) {
            $('#cat_menu_mobile').removeClass('open');
        }
        if (!$(e.target).closest('#search_mobile_btn, #search_form_mobile').length) {
            $('#search_form_mobile').removeClass('open');
        }
    });
});
</script>
</body>
</html>
