<?php
declare(strict_types=1);
/**
 * Header compartido con foto de portada y de perfil.
 * Variables esperadas antes del include: $config (array), $subtitle (string).
 */
$cover = $config['cover_photo'] ?? null;
$profile = $config['profile_photo'] ?? null;
$initials = bitacora_initials($config['athlete_name']);
?>
<header class="profile-header">
    <div class="cover"<?= $cover ? ' style="background-image:url(\'' . h($cover) . '\')"' : '' ?>></div>
    <div class="profile-body">
        <div class="avatar-wrap">
            <div class="avatar"<?= $profile ? ' style="background-image:url(\'' . h($profile) . '\')"' : '' ?>>
                <?php if (!$profile): ?><span><?= h($initials) ?></span><?php endif; ?>
            </div>
        </div>
        <h1><?= h($config['athlete_name']) ?></h1>
        <p class="subtitle"><?= h($subtitle) ?></p>
    </div>
</header>
