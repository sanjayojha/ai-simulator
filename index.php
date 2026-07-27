<?php
require_once __DIR__ . '/bootstrap/app.php';

use App\Settings;

$siteSettings = Settings::load_settings('site');
include_once "layouts/head.php";
?>

<body>
    <?php include_once 'layouts/page-header.php'; ?>
    <div class="container mt-4">
        <div class="row flex-column justify-content-center align-items-center p-2">
            <div>
                Welcome!<br>Choose your experience and test your communication skills with our AI simulator.<br>
                Let's see how you smile, speak, and connect!
            </div>
            <div class="formarea mt-4">
                <form>
                    <div class="mb-4">
                        <label for="userName" class="form-label">Enter your name</label>
                        <input type="text" class="form-control" name="userName" id="userName" placeholder="Your Name">
                    </div>
                    <div class="mb-4">
                        <label for="simulation" class="form-label">Choose your simulation</label>
                        <select class="form-select" name="simulation" id="simulation">
                            <option value="1">Sales Simulation — practice selling a product</option>
                            <option value="2">Social Conversation — have a friendly chat.</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="selectedAvatar" class="form-label">Who would you like to talk to?</label>
                        <div>
                            <img src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/img/Katya_Chair_Sitting_public.webp" alt="Female Avatar" class="avatar-option selected me-3" data-avatar="avatar1">
                            <img src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/img/Pedro_Chair_Sitting_public.webp" alt="Male Avatar" class="avatar-option" data-avatar="avatar2">
                            <input type="hidden" name="selectedAvatar" id="selectedAvatar" value="avatar1">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark">Start Conversation</button>
                </form>
            </div>
        </div>

    </div>

    <!-- Add this right after <body> -->
    <div id="loadingOverlay" style="display:none;" class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center bg-black text-white bg-opacity-75">
        <div class="text-center">
            <div class="spinner-border text-primary mb-2" role="status">
                <span class="visually-hidden"><?= __('loading', 'Loading...') ?></span>
            </div>
            <div><?= __('processing', 'Processing your request...') ?></div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const avatarOptions = document.querySelectorAll('.avatar-option');
            const selectedAvatarInput = document.getElementById('selectedAvatar');

            avatarOptions.forEach(option => {

                option.addEventListener('click', function(e) {

                    avatarOptions.forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedAvatarInput.value = this.getAttribute('data-avatar');
                });
            });

            const form = document.querySelector('form');
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                if (!formValidation()) {
                    return;
                }
                // Show loading overlay
                document.getElementById('loadingOverlay').style.display = 'flex';

                handleFormSubmit(form);
            });

            const formValidation = () => {
                const userName = document.getElementById('userName').value.trim();
                if (userName === '') {
                    alert('Please enter your name.');
                    return false;
                }
                return true;
            };

            const handleFormSubmit = (form) => {
                const formData = new FormData(form);
                const queryString = new URLSearchParams(formData).toString();
                window.location.href = `simulation.php?${queryString}`;
            };
        });
    </script>
</body>

</html>