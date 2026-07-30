<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>First Time Job Seeker Certificate</title>
<style>
/* ==========================================================================
   FONTS
========================================================================== */
:root {
    --font-classic: 'Tahoma', system-ui, -apple-system, sans-serif;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: var(--font-classic);
}

/* ==========================================================================
   THE CERTIFICATE (Letter size: 8.5in x 11in)
========================================================================== */
.certificate-paper {
    position: relative;
    box-sizing: border-box;
    width: 8.5in;
    height: 11in;
    min-width: 8.5in;
    min-height: 11in;
    background: #ffffff;
    color: #000000;
    padding: 0.5in;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    overflow: hidden;
}

.watermark-layer {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 5.36in;
    height: 5.15in;
    pointer-events: none;
    z-index: 1;
    opacity: 0.2;
}

.watermark-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: brightness(1.7) contrast(0.3);
}

.content-canvas {
    position: relative;
    width: 100%;
    height: 100%;
    z-index: 3;
    display: flex;
    flex-direction: column;
}

/* ==========================================================================
   CLASSIC VIEW STYLES
========================================================================== */
.view-classic {
    font-family: var(--font-classic);
}

.view-classic .header-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 1.5in;
    margin-bottom: 0.2in;
}

.view-classic .header-logo-left {
    position: relative;
    width: 1.17in;
    height: 1.17in;
}

.view-classic .logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.view-classic .header-logo-right {
    width: 1.60in;
    height: 1.47in;
}

.view-classic .header-text-block {
    flex: 1;
    text-align: center;
    font-size: 11pt;
    line-height: 1.35;
    font-weight: bold;
    color: #000000;
}

.view-classic .header-text-block .highlight-brgy {
    font-size: 12pt;
}

.view-classic .header-text-block .office-title {
    font-weight: normal;
    margin-top: 2px;
}

/* Title Section */
.view-classic .title-section {
    text-align: center;
    margin-top: 0.2in;
    margin-bottom: 0.15in;
}

.view-classic .cert-title {
    font-family: 'Inter', 'Arial Black', sans-serif;
    font-size: 26pt;
    font-weight: 800;
    color: #124768;
    letter-spacing: -0.01em;
    line-height: 1.2;
}

.view-classic .cert-subtitle {
    font-size: 11pt;
    font-weight: bold;
    color: #124768;
    margin-top: 4px;
}

/* Body Text Section */
.view-classic .body-section {
    font-size: 12pt;
    line-height: 1.7;
    color: #000000;
    margin-top: 0.15in;
}

.view-classic .main-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.2in;
}

.view-classic .secondary-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.2in;
}

.view-classic .signoff-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.2in;
}

.view-classic .validity-notice {
    font-size: 9pt;
    font-weight: bold;
    border: 1px solid #000;
    padding: 4px 8px;
    display: inline-block;
    margin-top: 0.1in;
    margin-bottom: 0.15in;
}

.view-classic .highlight-text {
    font-weight: bold;
}

/* Two-column signature section */
.view-classic .signature-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-top: 0.25in;
}

.view-classic .sig-col-left {
    width: 3.2in;
    text-align: center;
}

.view-classic .sig-col-right {
    width: 3.2in;
    text-align: center;
}

.view-classic .sig-label {
    font-size: 11pt;
    margin-bottom: 4px;
    text-align: left;
}

.view-classic .signature-line {
    width: 80%;
    height: 1px;
    background: #000000;
    margin: 0 auto 6px;
}

.view-classic .signature-name {
    font-weight: bold;
    font-size: 12pt;
}

.view-classic .signature-title {
    font-size: 11pt;
    color: #4b5563;
}

.view-classic .sig-date {
    font-size: 10pt;
    margin-top: 4px;
    color: #374151;
}

/* Decorative Year Watermark (bottom right) */
.view-classic .decorative-year-watermark {
    position: absolute;
    bottom: 0.3in;
    right: 0.6in;
    font-family: 'Arial Black', sans-serif;
    font-size: 36pt;
    font-weight: 900;
    text-shadow: 2px 2px 0px rgba(192, 192, 192, 0.2);
    background: linear-gradient(90deg,
        #A603AB 0%,
        #E81766 12%,
        #EE3F17 27%,
        #FFFF00 48%,
        #1A8D48 65%,
        #0819FB 79%,
        #A603AB 100%
    );
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    color: transparent;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
    pointer-events: none;
    z-index: 2;
}

@media print {
    body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
        margin: 0 !important;
        height: auto !important;
        min-height: auto !important;
    }
    .certificate-paper {
        transform: scale(1) !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0.5in !important;
        width: 8.5in !important;
        height: 11in !important;
        page-break-after: avoid;
        page-break-before: avoid;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

@page {
    size: letter portrait;
    margin: 0;
}
</style>
</head>
<body>

<div class="certificate-paper view-classic">

    <!-- Background Watermark Layer -->
    <div class="watermark-layer">
        <img src="{{OFFICIAL_SEAL_SRC}}" alt="Barangay Seal Watermark" class="watermark-img">
    </div>

    <!-- Content Canvas -->
    <div class="content-canvas">

        <!-- Header Section -->
        <div class="header-section">
            <div class="header-logo-left">
                <img src="{{BARANGAY_LOGO_SRC}}" alt="Barangay Seal" class="logo-img">
            </div>
            <div class="header-text-block">
                <div>Republic of the Philippines</div>
                <div>Province of Zambales</div>
                <div>Municipality of Subic</div>
                <div class="highlight-brgy">BARANGAY ASINAN POBLACION</div>
                <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
            </div>
            <div class="header-logo-right">
                <img src="{{BAGONG_PILIPINAS_LOGO_SRC}}" alt="Bagong Pilipinas" class="logo-img">
            </div>
        </div>

        <!-- Certificate Title -->
        <div class="title-section">
            <h1 class="cert-title">BARANGAY CERTIFICATION</h1>
            <div class="cert-subtitle">First Time Jobseekers Assistance Act</div>
        </div>

        <!-- Body Paragraphs -->
        <div class="body-section">

            <p class="main-paragraph">
                This is to certify that <span class="highlight-text">{{FULL_NAME}}</span>
                a resident of {{ADDRESS}} for <span class="highlight-text">{{YEARS_OF_RESIDENCY}}</span>
                years, is a qualified availee of RA 11261 or the First Time Jobseekers Assistance Act 2019.
            </p>

            <p class="secondary-paragraph">
                I further certify that the holder/bearer was informed of his/her rights, including the
                duties and responsibilities accorded by RA 11261 through the Oath of Undertaking he/she
                has signed and executed in the presence of Barangay Official/s.
            </p>

            <p class="signoff-paragraph">
                Signed this <span class="highlight-text">{{DATE_DAY}}{{DATE_SUFFIX}}</span>
                day of <span class="highlight-text">{{DATE_MONTH}}</span>,
                <span class="highlight-text">{{DATE_YEAR}}</span> in the Office of Punong Barangay
                of Asinan Poblacion Subic, Zambales.
            </p>

        </div>

        <!-- Validity Notice -->
        <div class="validity-notice">
            This certification is valid only for (1) one month from date of issuance.
        </div>

        <!-- Two-Column Signature Section -->
        <div class="signature-section">

            <!-- Left: Punong Barangay -->
            <div class="sig-col-left">
                <img src="{{CHAIRMAN_SIGNATURE_SRC}}" alt="Chairman Signature"
                     style="display:block;margin:0 auto 4px;max-height:0.6in;max-width:2.4in;object-fit:contain;">
                <div class="signature-line"></div>
                <div class="signature-name">{{CAPTAIN_NAME}}</div>
                <div class="signature-title">Punong Barangay</div>
                <div class="sig-date">Date: ____________________</div>
            </div>

            <!-- Right: Witnessed by Secretary -->
            <div class="sig-col-right">
                <div class="sig-label">Witnessed by:</div>
                <div style="height:0.6in;"></div>
                <div class="signature-line"></div>
                <div class="signature-name">{{SECRETARY_NAME}}</div>
                <div class="signature-title">Barangay Secretary</div>
                <div class="sig-date">Date: ____________________</div>
            </div>

        </div>

        <!-- Bottom Corner Year Watermark -->
        <div class="decorative-year-watermark">{{CERT_YEAR}}</div>

    </div>
</div>

</body>
</html>
