<!DOCTYPE html>
<html lang="<?= $locale ?? 'en-US' ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? __('default_title', 'Rolplay Demo') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <style>
        .primarybg {
            background-color: #245ba7;
        }

        .btn.primarybg:hover,
        .btn.primarybg:focus,
        .btn.primarybg:disabled,
        .btn.primarybg:active {
            background-color: #1e4f8f;
        }

        .headerbg {
            box-shadow: 0px 2px 5px 1px #c3c3c3;
            background-color: #eaeaea;
        }

        .logo {
            width: 140px;
            border: 0;
        }

        .avatar-option {
            width: 150px;
            height: auto;
            border: 2px solid transparent;
            border-radius: 8px;
            cursor: pointer;
        }

        .avatar-option.selected {
            border-color: #4c2bd0;
            box-shadow: 0 0 2px 3px rgba(70, 26, 190, 0.5);
        }

        #avatarCanvas {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #mediaElement {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .heygenAvatar,
        .userVideoStream {
            position: relative;
            width: 550px;
            height: 420px;
        }

        .analysisBox {
            overflow-y: auto;
        }

        .flashingText {
            animation: flash 1s infinite;
        }

        @keyframes flash {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0;
            }
        }
    </style>
</head>