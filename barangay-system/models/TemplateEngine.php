<?php

declare(strict_types=1);

class TemplateEngine
{
    private static array $imagePlaceholders = [
        'PHOTO',
        'BARANGAY_LOGO',
        'OFFICIAL_SEAL',
        'OFFICIAL_SEAL_WATERMARK',  // same image reused as background watermark in residency template
        'BAGONG_PILIPINAS_LOGO',    // right-side header logo (residency template)
        'CHAIRMAN_SIGNATURE',
    ];

    /**
     * Render a certificate master template with the given data.
     *
     * @param string $type  'Clearance' | 'Residency' | 'Indigency'
     * @param array  $data  Associative array of placeholder => value
     * @return string       Fully rendered HTML string (working document)
     */
    public static function render(string $type, array $data): string
    {
        $templateMap = [
            'Clearance' => __DIR__ . '/../templates/clearance.php',
            'Residency' => __DIR__ . '/../templates/residency.php',
            'Indigency' => __DIR__ . '/../templates/indigency.php',
        ];

        if (!isset($templateMap[$type])) {
            throw new InvalidArgumentException("Unknown certificate type: $type");
        }

        $templatePath = $templateMap[$type];
        if (!file_exists($templatePath)) {
            throw new RuntimeException("Template file not found: $templatePath");
        }

        $html = file_get_contents($templatePath);

        // Replace image placeholders with <img> tags
        foreach (self::$imagePlaceholders as $key) {
            $token = '{{' . $key . '}}';
            if (strpos($html, $token) !== false) {
                $value = $data[$key] ?? '';
                if ($value && file_exists(__DIR__ . '/../' . $value)) {
                    $replacement = '<img src="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
                        . '" alt="' . htmlspecialchars(strtolower($key), ENT_QUOTES, 'UTF-8')
                        . '" style="max-width:100%;height:auto;">';
                } else {
                    $replacement = '';
                    if ($value) {
                        error_log("TemplateEngine: image not found for $key: $value");
                    }
                }
                $html = str_replace($token, $replacement, $html);
            }
        }

        // Replace all remaining {{PLACEHOLDER}} tokens
        $html = preg_replace_callback('/\{\{([A-Z0-9_]+)\}\}/', function (array $m) use ($data): string {
            $key   = $m[1];
            $value = $data[$key] ?? null;
            if ($value === null) {
                error_log("TemplateEngine: missing placeholder value for $key");
                return '';
            }
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }, $html);

        return $html;
    }

    /**
     * Build the data array for a certificate from resident, settings, and request fields.
     */
    public static function buildData(
        array  $resident,
        array  $settings,
        array  $requestFields,
        int    $certNumber,
        string $certType
    ): array {
        $age = (new DateTime($resident['birthdate']))->diff(new DateTime('today'))->y;

        return array_merge([
            'FULL_NAME'                 => trim($resident['first_name'] . ' '
                                            . ($resident['middle_name'] ? $resident['middle_name'] . ' ' : '')
                                            . $resident['last_name']),
            'FIRST_NAME'                => $resident['first_name'],
            'LAST_NAME'                 => $resident['last_name'],
            'MIDDLE_NAME'               => $resident['middle_name'] ?? '',
            'ADDRESS'                   => $resident['address'],
            'BIRTHDATE'                 => $resident['birthdate'],
            'AGE'                       => (string) $age,
            'SEX'                       => $resident['sex'],
            'CIVIL_STATUS'              => $resident['civil_status'],
            'CITIZENSHIP'               => $resident['citizenship'],
            // Full date for simple templates (e.g. "January 5, 2026")
            'DATE'                      => date('F j, Y'),
            // Broken-out date parts for the formal IN WITNESS WHEREOF closing
            'DATE_DAY'                  => date('j'),
            'DATE_SUFFIX'               => self::daySuffix((int) date('j')),
            'DATE_MONTH'                => date('F'),
            'DATE_YEAR'                 => date('Y'),
            'BARANGAY'                  => $settings['barangay_name']               ?? '',
            'CAPTAIN_NAME'              => $settings['captain_name']                ?? '',
            'SECRETARY_NAME'            => $settings['secretary_name']              ?? '',
            'BARANGAY_LOGO'             => $settings['barangay_logo_path']          ?? '',
            'OFFICIAL_SEAL'             => $settings['official_seal_path']          ?? '',
            'OFFICIAL_SEAL_WATERMARK'   => $settings['official_seal_path']          ?? '',  // reuses same seal as watermark
            'BAGONG_PILIPINAS_LOGO'     => $settings['bagong_pilipinas_logo_path']  ?? '',
            'CHAIRMAN_SIGNATURE'        => $settings['chairman_signature_path']     ?? '',
            'PHOTO'                     => $resident['photo_path']                  ?? '',
            'CERT_NUMBER'               => str_pad((string) $certNumber, 4, '0', STR_PAD_LEFT),
            'CERT_TYPE'                 => $certType,
            'CERT_YEAR'                 => date('Y'),
        ], $requestFields);
    }

    /**
     * Returns the ordinal suffix (st, nd, rd, th) for a day number.
     */
    private static function daySuffix(int $day): string
    {
        if (in_array($day % 100, [11, 12, 13], true)) {
            return 'th';
        }
        return match ($day % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }
}
