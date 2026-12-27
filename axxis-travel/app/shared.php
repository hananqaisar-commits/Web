<?php

function h(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $source, string $key): string {
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function options(array $items, string $selected = ''): void {
    foreach ($items as $item) {
        $attribute = $item === $selected ? ' selected' : '';
        echo '<option'.$attribute.'>'.h($item).'</option>';
    }
}

function price(float $amount): string {
    return '£'.number_format($amount, fmod($amount, 1) == 0 ? 0 : 2);
}

function partyLabel(int $size): string {
    return $size === 2 ? 'Couple' : $size.' people';
}
