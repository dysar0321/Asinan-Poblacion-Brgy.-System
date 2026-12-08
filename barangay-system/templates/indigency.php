<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Indigency</title>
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
    margin-bottom: 0.4in;
}

.view-classic .cert-title {
    font-family: 'Inter', 'Arial Black', sans-serif;
    font-size: 34pt;
    font-weight: 800;
    color: #124768;
    letter-spacing: -0.01em;
}

/* Body Text Section */
.view-classic .body-section {
    font-size: 12pt;
    line-height: 1.7;
    color: #000000;
}

.view-classic .salutation {
    font-weight: bold;
    margin-bottom: 0.25in;
}

.view-classic .main-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.25in;
}

.view-classic .secondary-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.25in;
}

.view-classic .signoff-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.4in;
}

.view-classic .highlight-text {
    font-weight: bold;
}

/* Footer & Signatures — two columns: secretary (left) + captain (right) */
.view-classic .footer-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 0.6in;
    height: 1.2in;
    padding-bottom: 0.2in;
}

.view-classic .footer-left {
    width: 3in;
    
}

.view-classic .footer-right {
    width: 3in;
}

.view-classic .signature-block {
    text-align: center;
}

.view-classic .signature-line {
    width: 80%;
    height: 1px;
    background: #000000;
    margin: 0 auto 8px;
}

.view-classic .signature-name {
    font-weight: bold;
    font-size: 12pt;
}

.view-classic .signature-title {
    font-size: 11pt;
    color: #4b5563;
}

/* "Attested by:" sits above, with blank space for a signature before the line */
.view-classic .attest-label {
    font-size: 11pt;
    text-align: center;
    margin-bottom: 4px;
    position: relative;
    left: -0.8in; /* nudge just this label left — adjust as needed */
}

/* Blank space above the line reserved for an actual signature */
.view-classic .signature-space {
    height: 0.5in;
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

/* Control number (top right, under the header) */
.control-no-block {
    position: absolute;
    top: 1.52in;
    right: 0;
    text-align: right;
    font-size: 9pt;
    line-height: 1.3;
    color: #000000;
    z-index: 4;
}
.control-no-block .cert-control-no { font-weight: bold; font-family: 'Courier New', monospace; }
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
                <div>Province of {{PROVINCE}}</div>
                <div>Municipality of {{MUNICIPALITY}}</div>
                <div class="highlight-brgy">{{BARANGAY_UPPER}}</div>
                <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
            </div>
            <div class="header-logo-right">
                <img src="{{BAGONG_PILIPINAS_LOGO_SRC}}" alt="Bagong Pilipinas" class="logo-img">
            </div>
        </div>

        <!-- Certificate Title -->
        <div class="control-no-block">
            <div>Control No.: {{CONTROL_NO}}</div>
            <div>{{OR_LINE}}</div>
        </div>

        <div class="title-section">
            <h1 class="cert-title">BARANGAY INDIGENCY</h1>
        </div>

        <!-- Body Paragraphs -->
        <div class="body-section">

            <p class="salutation">TO WHOM IT MAY CONCERN,</p>

            <p class="main-paragraph">
                This is to certify that <span class="highlight-text">{{FULL_NAME}}</span>,
                of legal age, a bonafide resident of {{ADDRESS}} is an indigent and has
                no regular income.
            </p>

            <p class="secondary-paragraph">
                This certification is issued upon request of the abovementioned name for
                <strong>{{PURPOSE}}</strong>.
            </p>

            <p class="signoff-paragraph">
              <strong>IN WITNESS WHEREOF</strong>, I have here unto set my hand and affixed the official
              seal of this office, and issued this presents in the Municipality of {{MUNICIPALITY}},
              Province of {{PROVINCE}} this <span class="highlight-text">{{DATE_DAY}}{{DATE_SUFFIX}}</span>
              day of <span class="highlight-text">{{DATE_MONTH}}</span>,
              <span class="highlight-text">{{DATE_YEAR}}</span>.
          </p>

        </div>

        <!-- Signature block: Attested by (left) | Punong Barangay (right) -->
        <div class="footer-section">
            <div class="footer-left">
                <div class="signature-block">
                    <div class="attest-label">Attested by:</div>
                    <div class="signature-space"></div>
                    <div class="signature-line"></div>
                    <div class="signature-name">{{SECRETARY_NAME}}</div>
                    <div class="signature-title">Barangay Secretary</div>
                </div>
            </div>
            <div class="footer-right">
                <div class="signature-block">
                    <img src="{{CHAIRMAN_SIGNATURE_SRC}}" alt="signature" style="display:block;margin:0 auto 4px;max-height:0.6in;max-width:2.4in;object-fit:contain;">
                    <div class="signature-line"></div>
                    <div class="signature-name">{{CAPTAIN_NAME}}</div>
                    <div class="signature-title">Punong Barangay</div>
                </div>
            </div>
        </div>

        <!-- Bottom Corner Year Watermark -->
        <div class="decorative-year-watermark">{{CERT_YEAR}}</div>

    </div>
</div>

</body>
</html>