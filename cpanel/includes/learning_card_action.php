<?php
declare(strict_types=1);

function mana_learning_card_action(array $lesson, string $label): string
{
    $image = $lesson['image'] ?? null;
    $thumbnail = $image
        ? '<span class="learning-card-thumbnail"><img src="' . e(url($image)) . '" alt="" width="216" height="144" loading="lazy" decoding="async"></span>'
        : '';
    return '<span class="learning-card-action' . ($image ? ' learning-card-action-with-image' : '') . '">'
        . $thumbnail . '<span class="learning-link">' . e($label) . '</span></span>';
}
