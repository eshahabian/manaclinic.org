<?php
declare(strict_types=1);

function mana_learning_card_action(array $lesson, string $label): string
{
    $image = $lesson['image'] ?? null;
    $thumbnail = $image
        ? '<img src="' . e(url($image)) . '" alt="" width="72" height="48" loading="lazy" decoding="async">'
        : '';
    return '<span class="learning-link learning-card-action' . ($image ? ' learning-card-action-with-image' : '') . '">'
        . $thumbnail . e($label) . '</span>';
}
