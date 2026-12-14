<?php

if (! function_exists('current_locale')) {
    function current_locale(): string
    {
        $loc = service('request')->getLocale();
        return in_array($loc, ['id', 'en'], true) ? $loc : 'id';
    }
}

if (! function_exists('t')) {
    /**
     * Translate an application key from App.php in the active locale.
     *
     * @param array<int|string, scalar> $args
     */
    function t(string $key, array $args = []): string
    {
        return lang('App.' . $key, $args);
    }
}

if (! function_exists('status_label')) {
    function status_label(string $code): string
    {
        $clean = trim($code);
        if ($clean === '') {
            return '-';
        }
        $lookup = 'App.status.' . $clean;
        $translated = lang($lookup);
        return $translated === $lookup ? $clean : $translated;
    }
}

if (! function_exists('acct_name')) {
    /**
     * @param array<string, mixed> $row
     */
    function acct_name(array $row): string
    {
        if (current_locale() === 'en' && ! empty($row['account_name_en'])) {
            return (string) $row['account_name_en'];
        }
        return (string) ($row['account_name'] ?? '');
    }
}

if (! function_exists('jrn_name')) {
    /**
     * @param array<string, mixed> $row
     */
    function jrn_name(array $row): string
    {
        if (current_locale() === 'en' && ! empty($row['journal_name_en'])) {
            return (string) $row['journal_name_en'];
        }
        return (string) ($row['journal_name'] ?? '');
    }
}

if (! function_exists('js_i18n_payload')) {
    function js_i18n_payload(): string
    {
        $payload = [
            'locale'            => current_locale(),
            'processing'        => t('js.processing'),
            'searchRowLabel'    => t('js.search_row_label'),
            'searchPlaceholder' => t('js.search_placeholder'),
            'rowsLabel'         => t('js.rows_label'),
            'emptyFilter'       => t('js.empty_filter'),
            'resetSearch'       => t('js.reset_search'),
            'showingZero'       => t('js.showing_zero'),
            'showingRange'      => t('js.showing_range'),
            'pageLabel'         => t('js.page_label'),
            'Balanced'          => t('accounting.balanced'),
            'Unbalanced'        => t('accounting.unbalanced'),
            'daysUnit'          => t('common.days'),
            'hoursUnit'         => t('common.hours'),
            'unitsUnit'         => t('common.units'),
        ];

        return (string) json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
