<?php

namespace App;

class DashboardHelper
{
    /**
     * Return the six dashboard categories keyed by slug.
     *
     * @return array<string, string>
     */
    public static function getCategories(): array
    {
        return [
            'quran'      => 'Quran Hifz Revision',
            'project'    => 'Project of the Week',
            'subject'    => 'Subject of the Day',
            'book'       => 'Book of the Day',
            'religious'  => 'Religious Book of the Day',
            'electrical' => 'Past Knowledge (Electrical)',
        ];
    }

    /**
     * Return the icon map for each category.
     *
     * @return array<string, string>
     */
    public static function getIcons(): array
    {
        return [
            'quran'      => '📖',
            'project'    => '💻',
            'subject'    => '📚',
            'book'       => '📘',
            'religious'  => '🕌',
            'electrical' => '🔌',
        ];
    }

    /**
     * Resolve the display date from a query-string value.
     *
     * Returns today's date when the input is null or invalid.
     */
    public static function resolveDisplayDate(?string $queryDate): string
    {
        if ($queryDate !== null) {
            $ts = strtotime($queryDate);
            if ($ts !== false) {
                return date('Y-m-d', $ts);
            }
        }
        return date('Y-m-d');
    }

    /**
     * Calculate previous and next day strings.
     *
     * @return array{prev: string, next: string}
     */
    public static function getAdjacentDates(string $date): array
    {
        return [
            'prev' => date('Y-m-d', strtotime($date . ' -1 day')),
            'next' => date('Y-m-d', strtotime($date . ' +1 day')),
        ];
    }

    /**
     * Ensure every category has a task entry; fill missing ones with a placeholder.
     *
     * @param array<string, string> $categories
     * @param array<string, array{task: string, status: int, notes: string}> $tasks
     * @return array<string, array{task: string, status: int, notes: string}>
     */
    public static function fillMissingTasks(array $categories, array $tasks): array
    {
        foreach ($categories as $key => $label) {
            if (!isset($tasks[$key])) {
                $tasks[$key] = ['task' => '(No task set)', 'status' => 0, 'notes' => ''];
            }
        }
        return $tasks;
    }

    /**
     * Clamp a progress value to 0-100 and compute the SVG dash length.
     *
     * @return array{pct: int, dash: float}
     */
    public static function progressToDash(int $rawStatus): array
    {
        $pct  = max(0, min(100, $rawStatus));
        $dash = ($pct / 100) * 100;
        return ['pct' => $pct, 'dash' => $dash];
    }

    /**
     * Return the icon for a category, falling back to a bullet.
     */
    public static function iconFor(string $categoryKey): string
    {
        $icons = self::getIcons();
        return $icons[$categoryKey] ?? '•';
    }

    /**
     * Build the SQL placeholder string for a set of categories.
     *
     * @param array<string, string> $categories
     * @return string  e.g. "?,?,?,?,?,?"
     */
    public static function buildPlaceholders(array $categories): string
    {
        return implode(',', array_fill(0, count($categories), '?'));
    }

    /**
     * Build the mysqli bind-param type string (date + N category strings).
     *
     * @param array<string, string> $categories
     */
    public static function buildBindTypes(array $categories): string
    {
        return str_repeat('s', count($categories) + 1);
    }

    /**
     * Format a date for human-readable display (e.g. "Wednesday, 04 Jun 2025").
     */
    public static function formatDisplayDate(string $date): string
    {
        return date('l, d M Y', strtotime($date));
    }
}
