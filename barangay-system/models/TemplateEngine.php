<?php

declare(strict_types=1);

require_once __DIR__ . '/Certificate.php';

class TemplateEngine
{
    private static array $imagePlaceholders = [
        'PHOTO',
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
            'Clearance'         => __DIR__ . '/../templates/clearance.php',
            'Residency'         => __DIR__ . '/../templates/residency.php',
            'Indigency'         => __DIR__ . '/../templates/indigency.php',
            'FirstTimeJobSeeker' => __DIR__ . '/../templates/firsttimejobseeker.php',
            'OathOfUndertaking'  => __DIR__ . '/../templates/oathofundertaking.php',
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
                    // Use an absolute URL so the image resolves correctly when the
                    // rendered HTML is displayed inside an iframe or loaded standalone.
                    $absoluteUrl = self::assetUrl($value);
                    $replacement = '<img src="' . htmlspecialchars($absoluteUrl, ENT_QUOTES, 'UTF-8')
                        . '" alt="' . htmlspecialchars(strtolower(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8')
                        . '">';
                    // Note: NO inline style — let the template's own CSS class control
                    // dimensions, object-fit, filters (important for watermark images).
                } else {
                    $replacement = '';
                    if ($value) {
                        error_log("TemplateEngine: image not found for $key: $value");
                    }
                }
                $html = str_replace($token, $replacement, $html);
            }
        }

        // Control number: wrapped in a marker so finalize can stamp the real number.
        if (strpos($html, '{{CONTROL_NO}}') !== false) {
            $html = str_replace(
                '{{CONTROL_NO}}',
                '<span class="' . Certificate::NUMBER_MARKER_CLASS . '">' . htmlspecialchars((string) ($data['CONTROL_NO'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span>',
                $html
            );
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

        return self::removeEmptyImages($html);
    }

    /**
     * Drop <img> tags that have no picture (empty src, or a missing upload),
     * so no broken-image box or label such as "Barangay Seal" is printed.
     */
    public static function removeEmptyImages(string $html): string
    {
        return (string) preg_replace_callback('#<img\b[^>]*>#i', static function (array $m): string {
            if (!preg_match('#\bsrc\s*=\s*(["\'])(.*?)\1#is', $m[0], $src)) {
                return '';
            }
            $url = trim(html_entity_decode($src[2], ENT_QUOTES, 'UTF-8'));
            // Empty, or a bare folder link (the old version wrote http://host/folder/ when no image was set)
            if ($url === '' || substr($url, -1) === '/') {
                return '';
            }
            if (preg_match('#^assets/uploads/[^/]+$#', $url) && !is_file(__DIR__ . '/../' . $url)) {
                return '';
            }
            return $m[0];
        }, $html);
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
        $female   = ($resident['sex'] ?? '') === 'Female';
        $barangay = (string) ($settings['barangay_name'] ?? '');
        $short    = trim((string) preg_replace('/^\s*(barangay|brgy\.?)\s+/i', '', $barangay));
        $years    = trim((string) ($requestFields['YEARS_OF_RESIDENCY'] ?? ''));
        $yearsNum = (int) $years;
        $orNumber = trim((string) ($requestFields['OR_NUMBER'] ?? ''));
        $fee      = trim((string) ($requestFields['FEE'] ?? ''));
        $orLine   = $orNumber !== '' ? 'O.R. No.: ' . $orNumber : '';
        if ($fee !== '' && is_numeric($fee)) {
            $orLine .= ($orLine !== '' ? ' · ' : '') . 'Paid: PHP ' . number_format((float) $fee, 2);
        }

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
            'BARANGAY'                  => $barangay,
            'BARANGAY_UPPER'            => mb_strtoupper($barangay),
            'BARANGAY_SHORT'            => $short,
            'MUNICIPALITY'              => $settings['municipality']                ?? '',
            'PROVINCE'                  => $settings['province']                    ?? '',
            'HIS_HER'                   => $female ? 'her' : 'his',
            'HE_SHE'                    => $female ? 'she' : 'he',
            'HIM_HER'                   => $female ? 'her' : 'him',
            // "since birth" unless a number of years was entered
            'RESIDENCY_PHRASE'          => $yearsNum > 0
                                            ? 'for ' . $yearsNum . ' year' . ($yearsNum === 1 ? '' : 's')
                                            : 'since birth',
            'CONTROL_NO'                => Certificate::formatNumber($certType, date('Y'), $certNumber),
            'BIRTHDATE_LONG'            => date('F j, Y', strtotime($resident['birthdate'])),
            'CAPTAIN_NAME'              => $settings['captain_name']                ?? '',
            'SECRETARY_NAME'            => $settings['secretary_name']              ?? '',
            'BARANGAY_LOGO'             => $settings['barangay_logo_path']          ?? '',
            'OFFICIAL_SEAL'             => $settings['official_seal_path']          ?? '',
            'OFFICIAL_SEAL_WATERMARK'   => $settings['official_seal_path']          ?? '',  // reuses same seal as watermark
            'BAGONG_PILIPINAS_LOGO'     => $settings['bagong_pilipinas_logo_path']  ?? '',
            'CHAIRMAN_SIGNATURE'        => $settings['chairman_signature_path']     ?? '',
            'PHOTO'                     => $resident['photo_path']                  ?? '',
            // Absolute URL versions — used directly in src="" attributes in templates
            'BARANGAY_LOGO_SRC'         => self::assetUrl($settings['barangay_logo_path']          ?? ''),
            'BAGONG_PILIPINAS_LOGO_SRC' => self::assetUrl($settings['bagong_pilipinas_logo_path']  ?? ''),
            'OFFICIAL_SEAL_SRC'         => self::assetUrl($settings['official_seal_path']          ?? ''),
            'CHAIRMAN_SIGNATURE_SRC'    => self::assetUrl($settings['chairman_signature_path']     ?? ''),
            'CERT_NUMBER'               => str_pad((string) $certNumber, 4, '0', STR_PAD_LEFT),
            'CERT_TYPE'                 => $certType,
            'CERT_YEAR'                 => date('Y'),
            // Default for request-specific fields — overridden by $requestFields when present
            'YEARS_OF_RESIDENCY'        => '',
            'PURPOSE'                   => '',
            'BUSINESS_NAME'             => '',
            'REMARKS'                   => '',
            'REQUESTED_BY'              => '',
            'RELATIONSHIP'              => '',
            'CTA_NUMBER'                => '',
            'CTA_ISSUED_AT'             => '',
            'CTA_DATE_ISSUED'           => '',
            'OR_NUMBER'                 => '',
            'FEE'                       => '',
            'OR_LINE'                   => $orLine,
        ], $requestFields);
    }

    /**
     * Link for an uploaded image, relative to the app folder (e.g. "assets/uploads/foo.jpg").
     *
     * Relative links keep working when the system is moved to another PC,
     * folder or port, and when it is opened from another PC by IP address.
     * Empty when no image is set or the file is missing.
     */
    private static function assetUrl(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, '/');
        if ($relativePath === '' || !is_file(__DIR__ . '/../' . $relativePath)) {
            return '';
        }
        return $relativePath;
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
